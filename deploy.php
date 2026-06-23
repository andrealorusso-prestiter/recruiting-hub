<?php

namespace Deployer;

require 'vendor/autoload.php';

import('recipe/laravel.php');

// ─── Configurazione progetto ───────────────────────────────────────────────

set('application', 'laravel-test');

// Per test locale usiamo la path del repo git corrente.
// In produzione sostituisci con: 'git@github.com:your-org/laravel-test.git'
set('repository', '/home/andrealorusso/projects/laravel-test');

set('git_tty', false);          // disabilita TTY (richiesto in CI/CD e locale)
set('keep_releases', 3);        // mantieni gli ultimi 3 release

// In locale non c'è un web server → usiamo chmod diretto invece di chown/ACL.
// In produzione imposta 'http_user' con l'utente del tuo web server (es: www-data).
set('writable_mode', 'chmod');
set('writable_chmod_mode', '0775');

// Shared: non vengono sovrascritti ad ogni release (dati persistenti)
add('shared_files', ['.env']);
add('shared_dirs', ['storage']);

// Directory che devono essere writable dal web server
add('writable_dirs', [
    'bootstrap/cache',
    'storage',
    'storage/app',
    'storage/app/public',
    'storage/framework',
    'storage/framework/cache',
    'storage/framework/sessions',
    'storage/framework/views',
    'storage/logs',
]);

// ─── Host: localhost (test locale senza SSH) ───────────────────────────────
// Deployer esegue i comandi direttamente sulla macchina locale.
// Utile per testare la pipeline senza infrastruttura remota.

localhost('local')
    ->set('deploy_path', '/tmp/laravel-deploy/laravel-test')
    ->set('branch', 'master');

// ─── Host: Docker via SSH ──────────────────────────────────────────────────
// Container `deploy-target` definito in compose.yaml, porta 2222:22.
// Chiave SSH generata in ~/.ssh/deployer_key.
// Avvia con: docker compose up -d deploy-target
// Deploy con: vendor/bin/dep deploy docker-local

host('docker-local')
    ->set('hostname', '127.0.0.1')
    ->set('port', 2222)
    ->set('remote_user', 'sail')
    ->set('identity_file', '~/.ssh/deployer_key')
    ->set('deploy_path', '/var/www/deployed/laravel-test')
    ->set('ssh_arguments', ['-o StrictHostKeyChecking=no']);

// ─── Override deploy:update_code ──────────────────────────────────────────
// Usiamo upload() (rsync da locale a remoto) invece del default git bare repo,
// che su questo ambiente WSL viene bloccato da safe.bareRepository=explicit.
// upload() funziona per entrambi gli host: localhost (copia locale) e SSH (rsync over SSH).

task('deploy:update_code', function () {
    $releasePath = get('release_path');

    upload(__DIR__ . '/', $releasePath . '/', [
        'options' => [
            '--exclude=vendor',
            '--exclude=.git',
            '--exclude=node_modules',
            '--exclude=storage',
            '--exclude=.env',
            '--exclude=.dep',
        ],
    ]);

    info('Codice caricato via rsync/upload');
})->desc('Carica i file sorgente nel release corrente via rsync');

// ─── Task: carica .env iniziale ────────────────────────────────────────────
// Al primo deploy copia il .env locale nella shared directory del server.
// Nei deploy successivi il file non viene toccato (è shared).

task('deploy:upload_env', function () {
    $sharedEnv = get('deploy_path') . '/shared/.env';
    // -s controlla che il file esista E non sia vuoto.
    // deploy:shared crea shared/.env vuoto prima di questo task, quindi -f non basta.
    if (!test("[ -s $sharedEnv ]")) {
        upload(__DIR__ . '/.env', $sharedEnv);
        info('.env caricato in shared/');
    }
})->desc('Carica .env se assente o vuoto nel percorso shared');

// ─── Pipeline di deploy ────────────────────────────────────────────────────

task('deploy', [
    'deploy:info',           // mostra info versione e branch
    'deploy:setup',          // crea struttura directory sul server
    'deploy:lock',           // crea lock file (evita deploy concorrenti)
    'deploy:release',        // crea nuova directory release (es: releases/1)
    'deploy:update_code',    // git clone/pull dal repository
    'deploy:shared',         // crea symlink a shared files/dirs
    'deploy:vendors',        // composer install --no-dev --optimize-autoloader
    'deploy:writable',       // chmod su writable_dirs
    'deploy:upload_env',     // carica .env iniziale se assente
    'artisan:storage:link',  // php artisan storage:link
    'artisan:config:cache',  // php artisan config:cache
    'artisan:route:cache',   // php artisan route:cache
    'artisan:view:cache',    // php artisan view:cache
    'artisan:migrate',       // php artisan migrate --force
    'deploy:symlink',        // sposta current -> nuovo release
    'deploy:unlock',         // rimuove lock file
    'deploy:cleanup',        // elimina release vecchi (oltre keep_releases)
    'deploy:success',        // messaggio di successo
]);

after('deploy:failed', 'deploy:unlock');
