# Guida CI/CD per progetto PHP 8.2 (Zend Framework 1 (zf1-future))

Questa guida ti accompagna nell'implementazione completa di:

- **CI** (test, analisi statica, coverage) con GitHub Actions
- **Versionamento semantico** automatico con Release Please
- **CD** (deploy su staging e produzione) con Deployer, release nominate per tag e rollback semplice

Segui i passi in ordine. Ogni file citato è incluso nel pacchetto.

---

## Indice dei file forniti

| File | Destinazione nel repo | Scopo |
|------|----------------------|-------|
| `ci.yml` | `.github/workflows/ci.yml` | Pipeline di test e qualità |
| `deploy.yml` | `.github/workflows/deploy.yml` | Deploy staging + produzione |
| `release-please.yml` | `.github/workflows/release-please.yml` | Versionamento automatico |
| `release-please-config.json` | `release-please-config.json` | Config Release Please |
| `.release-please-manifest.json` | `.release-please-manifest.json` | Versione corrente |
| `deploy.php` | `deploy.php` (root) | Ricetta Deployer |
| `phpstan.neon` | `phpstan.neon` | Config analisi statica |
| `phpstan-baseline.neon` | `phpstan-baseline.neon` | Debito tecnico congelato |
| `phpunit.xml` | `phpunit.xml` | Config test + coverage |
| `commitlint.config.js` | `commitlint.config.js` | Validazione commit |
| `composer.json.example` | confronta con il tuo `composer.json` | Dipendenze di riferimento |
| `.gitignore` | `.gitignore` | File da escludere |
| `examples/` | cartella di riferimento | Snippet ed esempi |

---

## Fase 0 — Prerequisiti

Prima di iniziare assicurati di avere:

- Repository su GitHub con i branch `master` e `staging`
- Un server di produzione e (idealmente) uno di staging, con accesso SSH
- PHP 8.2 installato sul/sui server, con PHP-FPM
- Composer installato sul/sui server (se la tua app lo usa per le dipendenze)
- I test PHPUnit già funzionanti in locale

---

## Fase 1 — Preparazione del codice per PHP 8.2

1. **Aggiorna `composer.json`** confrontandolo con `composer.json.example`. Punti chiave:
   - vincola PHP a `>=8.2 <8.3`
   - usa `shardj/zf1-future: ^1.25` (l'ultima versione, testata fino a PHP 8.2)
   - aggiungi `phpunit/phpunit: ^9.6` e `phpstan/phpstan` tra le `require-dev`

2. **Aggiorna le dipendenze** ed esegui i test in locale:
   ```bash
   composer update
   vendor/bin/phpunit
   ```

3. **Sistema le proprietà dinamiche.** Su PHP 8.2 le proprietà dinamiche sono
   deprecate. Vedi `examples/AllowDynamicProperties.php`: aggiungi
   `#[\AllowDynamicProperties]` alle tue sottoclassi di `Zend_Db_Table_Row`,
   `Zend_Config`, ecc. dove assegni proprietà non dichiarate. PHPStan ti aiuterà
   a trovarle.

4. **Gestisci `error_reporting`.** In produzione tieni i deprecation silenziati
   (`E_ALL & ~E_DEPRECATED`), ma in test/CI lasciali visibili per intercettare
   problemi reali.

---

## Fase 2 — Configurazione dei test e della qualità

1. Copia `phpunit.xml` nella root. Modifica i percorsi `library/MioProgetto`
   con il nome reale del tuo codice (NON la cartella `library/Zend`).

2. Copia `phpstan.neon` e `phpstan-baseline.neon` nella root. Modifica i `paths`
   con le tue cartelle reali.

3. **Genera la baseline** di PHPStan per congelare gli errori esistenti:
   ```bash
   vendor/bin/phpstan analyse --generate-baseline --memory-limit=512M
   ```
   Da qui in poi PHPStan fallirà solo sui *nuovi* errori. Rigenera la baseline
   periodicamente man mano che sistemi il codice, per ridurre il debito.

4. Verifica in locale che coverage e analisi girino:
   ```bash
   vendor/bin/phpunit --coverage-text
   vendor/bin/phpstan analyse
   ```

---

## Fase 3 — Pipeline CI su GitHub Actions

1. Copia `ci.yml` in `.github/workflows/ci.yml`.

2. Adatta, se necessario, l'elenco delle estensioni PHP e la **soglia di
   coverage** (parametro `percentage`, default `70`). Per una codebase legacy
   parti basso e alza nel tempo.

3. Fai commit e push. Apri una Pull Request di prova verso `staging`: la CI deve
   partire ed eseguire validazione, PHPStan, PHPUnit e il gate di coverage.

4. **Proteggi i branch.** Su GitHub: *Settings -> Branches -> Add rule* per
   `master` e `staging`:
   - richiedi il superamento della CI prima del merge ("Require status checks")
   - richiedi una Pull Request prima del merge

---

## Fase 4 — Versionamento semantico

1. Adotta i **Conventional Commits**. Copia `commitlint.config.js` nella root e
   (opzionale ma consigliato) installa il gancio locale:
   ```bash
   npm install --save-dev @commitlint/cli @commitlint/config-conventional husky
   npx husky init
   echo 'npx --no-install commitlint --edit "$1"' > .husky/commit-msg
   ```

2. Copia i tre file di Release Please:
   - `.github/workflows/release-please.yml`
   - `release-please-config.json`
   - `.release-please-manifest.json` (imposta la versione di partenza, es. `0.1.0`)

3. Come funziona: ad ogni push su `master`, Release Please apre/aggiorna una
   **"release PR"** che raccoglie i commit e propone il changelog e il bump di
   versione. Quando **mergi quella PR**, crea il tag `vX.Y.Z` e la GitHub Release.

   - `fix:` -> bump PATCH
   - `feat:` -> bump MINOR
   - `feat!:` o `BREAKING CHANGE:` -> bump MAJOR

---

## Fase 5 — Preparazione del server

1. **Crea un utente dedicato** `deploy` (non root) sul server e dagli i permessi
   sulla directory di deploy:
   ```bash
   sudo adduser --disabled-password deploy
   sudo mkdir -p /var/www/app
   sudo chown deploy:deploy /var/www/app
   ```

2. **Genera una coppia di chiavi SSH** dedicata al deploy (sulla tua macchina o
   in un ambiente sicuro):
   ```bash
   ssh-keygen -t ed25519 -C "github-actions-deploy" -f deploy_key
   ```
   - aggiungi la **chiave pubblica** (`deploy_key.pub`) a
     `~deploy/.ssh/authorized_keys` sul server
   - la **chiave privata** la metti tra i secret di GitHub (Fase 6)

3. **Configura l'accesso git del server al repo.** L'utente `deploy` deve poter
   clonare il repository: aggiungi una deploy key di GitHub (Settings del repo ->
   Deploy keys) corrispondente a una chiave dell'utente `deploy`.

4. **Installa `cachetool`** sul server per il reset dell'OPcache:
   ```bash
   curl -sLO https://github.com/gordalina/cachetool/releases/latest/download/cachetool.phar
   chmod +x cachetool.phar && sudo mv cachetool.phar /usr/local/bin/cachetool
   ```

5. **Crea il file di configurazione condiviso.** Vedi
   `examples/application.local.ini.example`. Sul server:
   ```bash
   mkdir -p /var/www/app/shared/application/configs
   # crea application.local.ini con le credenziali reali
   ```

6. **Configura il web server** con DocumentRoot sul symlink `current/public`.
   Vedi `examples/webserver-config.txt`.

---

## Fase 6 — Configurazione del deploy

1. Copia `deploy.php` nella root del repo. **Modifica i segnaposto**:
   - `repository` con l'URL del tuo repo
   - `hostname`, `deploy_path` e `php_fpm_socket` di `production` e `staging`
   - l'URL del task `deploy:health`
   - i percorsi in `shared_files` / `shared_dirs` secondo la tua app

2. Copia `.github/workflows/deploy.yml`.

3. **Configura i secret** su GitHub (*Settings -> Secrets and variables ->
   Actions*):
   - `SSH_PRIVATE_KEY`: la chiave privata generata alla Fase 5
   - `DEPLOY_HOST`: l'hostname del server (per `ssh-keyscan`)

4. **Configura gli Environment** (*Settings -> Environments*):
   - crea `staging` e `production`
   - su `production` abilita **"Required reviewers"** e aggiungi te stesso/il
     team: questo crea il gate di **approvazione manuale** prima del deploy in
     produzione

---

## Fase 7 — Primo deploy e verifica

1. **Test su staging.** Fai merge di una PR su `staging`: parte `deploy.yml`,
   che esegue `dep deploy staging`. La prima release avrà un nome a timestamp
   (es. `20260612_103000`).

2. **Verifica la struttura** sul server:
   ```
   /var/www/app/
   |- releases/20260612_103000/
   |- shared/
   `- current -> releases/20260612_103000
   ```

3. **Primo rilascio in produzione.** Fai merge della release PR di Release
   Please su `master`. Viene creato il tag (es. `v0.2.0`), che innesca il deploy
   in produzione. **Approva** il deploy nell'Environment quando richiesto.

4. **Verifica** che la release in produzione abbia il nome del tag:
   ```
   /var/www/app/releases/v0.2.0/
   current -> releases/v0.2.0
   ```

---

## Fase 8 — Rollback

Se una release ha problemi, il rollback è immediato e atomico:

```bash
# Dalla tua macchina, con Deployer installato:
dep rollback production
```

Questo ripunta il symlink `current` alla release precedente (in ordine
cronologico di deploy). Nessun rebuild, nessun downtime: è solo uno switch di
symlink. Deployer tiene fino a `keep_releases` (5) release sul server, quindi hai
profondità di rollback su più versioni.

> **Attenzione alle migrazioni di database.** Il rollback del codice è
> istantaneo, ma **non** annulla le migrazioni del DB. Per restare sempre
> "rollback-safe", usa il pattern *expand/contract*: prima aggiungi colonne
> nullable e codice retrocompatibile (expand), e rimuovi il vecchio schema solo
> in una release successiva (contract), quando sei certo di non dover tornare
> indietro. Evita migrazioni distruttive nello stesso rilascio che le sfrutta.

---

## Risoluzione problemi comuni

- **Deprecation "dynamic property"** in produzione: applica
  `#[\AllowDynamicProperties]` alla sottoclasse interessata (Fase 1, punto 3).

- **La nuova release non viene servita** dopo il deploy: è quasi sempre
  l'OPcache. Verifica che `deploy:opcache` giri e che il socket PHP-FPM in
  `deploy.php` sia corretto.

- **Re-deploy dello stesso tag fallisce**: è atteso, i tag sono immutabili. Se
  devi rifare un deploy, crea un nuovo tag patch (es. `v0.2.1`).

- **PHPUnit non parte su 8.2** con `Zend_Test_PHPUnit_ControllerTestCase`:
  verifica di essere su PHPUnit 9.x e di avere `yoast/phpunit-polyfills` se i
  test ZF1 lo richiedono.
