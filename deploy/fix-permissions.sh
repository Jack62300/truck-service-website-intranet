#!/bin/bash
# Script pour corriger les permissions du projet TWV Intranet
# Propriétaire: www-data:www-data

set -e

APP_DIR="/var/www/app/twv/twvparkintranet"
APP_USER="www-data"
APP_GROUP="www-data"

echo "==> Correction des permissions pour $APP_DIR"

# Définir le propriétaire
sudo chown -R ${APP_USER}:${APP_GROUP} "$APP_DIR"

# Permissions des dossiers (775 = rwxrwxr-x)
sudo find "$APP_DIR" -type d -exec chmod 775 {} \;

# Permissions des fichiers (664 = rw-rw-r--)
sudo find "$APP_DIR" -type f -exec chmod 664 {} \;

# Rendre les scripts exécutables
sudo chmod +x "$APP_DIR/bin/console"
[ -f "$APP_DIR/bin/phpunit" ] && sudo chmod +x "$APP_DIR/bin/phpunit"
[ -d "$APP_DIR/deploy" ] && sudo chmod +x "$APP_DIR/deploy/"*.sh 2>/dev/null || true

# Permissions spéciales pour var/ (cache, logs, sessions)
sudo chmod -R 775 "$APP_DIR/var" 2>/dev/null || mkdir -p "$APP_DIR/var" && sudo chmod -R 775 "$APP_DIR/var"

# Permissions spéciales pour public/uploads
[ -d "$APP_DIR/public/uploads" ] && sudo chmod -R 775 "$APP_DIR/public/uploads"

# ACLs pour www-data sur var/ et uploads/
sudo setfacl -R -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/var" 2>/dev/null || true
sudo setfacl -dR -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/var" 2>/dev/null || true
sudo setfacl -R -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/public/uploads" 2>/dev/null || true
sudo setfacl -dR -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/public/uploads" 2>/dev/null || true

echo "==> Permissions corrigées avec succès!"
echo "    Propriétaire: ${APP_USER}:${APP_GROUP}"
echo "    Dossiers: 775"
echo "    Fichiers: 664"
