#!/bin/bash
set -e

# Copia la chiave pubblica montata in authorized_keys dell'utente sail
if [ -f /run/deployer_key.pub ]; then
    cat /run/deployer_key.pub > /home/sail/.ssh/authorized_keys
    chown sail:sail /home/sail/.ssh/authorized_keys
    chmod 600 /home/sail/.ssh/authorized_keys
    echo "[deploy-target] authorized_keys configurato"
else
    echo "[deploy-target] WARN: nessuna chiave pubblica trovata in /run/deployer_key.pub"
fi

# Genera le host key SSH se non esistono
ssh-keygen -A

# Avvia PHP-FPM
mkdir -p /run/php
php-fpm8.2 --daemonize

# Avvia Nginx
nginx

# Tieni il container vivo con sshd in foreground
exec /usr/sbin/sshd -D
