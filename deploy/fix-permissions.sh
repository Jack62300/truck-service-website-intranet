#!/bin/bash
# Script pour corriger les permissions du projet TWV Intranet
# Propriétaire: jack:www-data

set -e

APP_DIR="/var/www/app/twv/twvparkintranet"

echo "==> Correction des permissions pour $APP_DIR"

# Définir le propriétaire
sudo chown -R jack:www-data "$APP_DIR"

# Permissions des dossiers (775 = rwxrwxr-x)
sudo find "$APP_DIR" -type d -exec chmod 775 {} \;

# Permissions des fichiers (664 = rw-rw-r--)
sudo find "$APP_DIR" -type f -exec chmod 664 {} \;

# Rendre les scripts exécutables
sudo chmod +x "$APP_DIR/bin/console"
sudo chmod +x "$APP_DIR/bin/phpunit"
[ -d "$APP_DIR/deploy" ] && sudo chmod +x "$APP_DIR/deploy/"*.sh 2>/dev/null || true

# Permissions spéciales pour var/ (cache, logs, sessions)
sudo chmod -R 775 "$APP_DIR/var" 2>/dev/null || mkdir -p "$APP_DIR/var" && sudo chmod -R 775 "$APP_DIR/var"

# Permissions spéciales pour public/uploads
[ -d "$APP_DIR/public/uploads" ] && sudo chmod -R 775 "$APP_DIR/public/uploads"

# S'assurer que www-data peut écrire dans var/
sudo setfacl -R -m u:www-data:rwX -m g:www-data:rwX "$APP_DIR/var" 2>/dev/null || true
sudo setfacl -dR -m u:www-data:rwX -m g:www-data:rwX "$APP_DIR/var" 2>/dev/null || true

echo "==> Permissions corrigées avec succès!"
echo "    Propriétaire: jack:www-data"
echo "    Dossiers: 775"
echo "    Fichiers: 664"
