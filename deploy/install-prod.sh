#!/bin/bash
# ============================================================
# TWV Intranet - Script d'installation automatique en production
# ============================================================
# Usage: sudo bash deploy/install-prod.sh
# Cible: Ubuntu 22.04+ LTS (serveur frais)
# ============================================================

set -euo pipefail

# ============================================================
# COULEURS & FONCTIONS UTILITAIRES
# ============================================================

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

log()   { echo -e "${GREEN}[TWV]${NC} $1"; }
info()  { echo -e "${BLUE}[INFO]${NC} $1"; }
warn()  { echo -e "${YELLOW}[WARN]${NC} $1"; }
error() { echo -e "${RED}[ERREUR]${NC} $1"; exit 1; }
step()  { echo -e "\n${CYAN}══════════════════════════════════════════${NC}"; echo -e "${CYAN}  $1${NC}"; echo -e "${CYAN}══════════════════════════════════════════${NC}\n"; }

confirm() {
    read -rp "$(echo -e "${YELLOW}$1 [O/n] ${NC}")" response
    [[ -z "$response" || "$response" =~ ^[OoYy]$ ]]
}

# ============================================================
# CONSTANTES
# ============================================================

APP_DIR="/var/www/app/twv/twvparkintranet"
GIT_BARE_DIR="/srv/git/twvparkintranet.git"
LOG_DIR="/var/log/twvparkintranet"
PHP_VERSION="8.3"
DB_NAME="twvwebsite"
DB_USER="twv_user"
APP_USER="www-data"
APP_GROUP="www-data"
LOCK_FILE="/var/lock/twv-install.lock"

# ============================================================
# VÉRIFICATIONS PRÉLIMINAIRES
# ============================================================

step "1/22 - Vérifications préliminaires"

# Root requis
if [[ $EUID -ne 0 ]]; then
    error "Ce script doit être exécuté en root (sudo bash $0)"
fi

# Ubuntu uniquement
if ! grep -qi "ubuntu" /etc/os-release 2>/dev/null; then
    error "Ce script est prévu pour Ubuntu. OS détecté : $(cat /etc/os-release | grep PRETTY_NAME | cut -d= -f2)"
fi

# Pas déjà installé
if [[ -f "$LOCK_FILE" ]]; then
    error "Une installation TWV existe déjà ($LOCK_FILE). Supprimez ce fichier pour forcer la réinstallation."
fi

if [[ -d "$APP_DIR/.git" ]]; then
    error "Le projet semble déjà installé dans $APP_DIR. Supprimez le dossier pour réinstaller."
fi

log "Ubuntu détecté : $(lsb_release -ds)"
log "Vérifications OK"

# ============================================================
# COLLECTE DES PARAMÈTRES
# ============================================================

step "2/22 - Configuration interactive"

echo -e "${CYAN}Renseignez les paramètres de votre installation :${NC}\n"

# Nom de domaine
read -rp "Nom de domaine (ex: app.twvsecurity.fr) : " DOMAIN
[[ -z "$DOMAIN" ]] && error "Le nom de domaine est obligatoire"

# URL du dépôt Git
read -rp "URL du dépôt Git à cloner : " GIT_URL
[[ -z "$GIT_URL" ]] && error "L'URL du dépôt Git est obligatoire"

# Mot de passe MariaDB
while true; do
    read -rsp "Mot de passe MariaDB pour $DB_USER : " DB_PASS
    echo
    [[ -n "$DB_PASS" ]] && break
    warn "Le mot de passe ne peut pas être vide"
done

# Email Let's Encrypt
read -rp "Email pour Let's Encrypt (certificat SSL) : " LE_EMAIL
[[ -z "$LE_EMAIL" ]] && error "L'email Let's Encrypt est obligatoire"

# APP_SECRET
read -rp "APP_SECRET Symfony (laisser vide pour auto-générer) : " APP_SECRET
if [[ -z "$APP_SECRET" ]]; then
    APP_SECRET=$(openssl rand -hex 32)
    info "APP_SECRET auto-généré : ${APP_SECRET:0:8}..."
fi

# QR_CODE_SECRET_KEY
QR_SECRET=$(openssl rand -hex 32)
info "QR_CODE_SECRET_KEY auto-généré"

# SMTP
echo ""
info "Configuration SMTP (envoi d'emails)"
read -rp "  SMTP Host (ex: smtp.gmail.com) : " SMTP_HOST
read -rp "  SMTP Port (ex: 587) [587] : " SMTP_PORT
SMTP_PORT=${SMTP_PORT:-587}
read -rp "  SMTP Utilisateur : " SMTP_USER
read -rsp "  SMTP Mot de passe : " SMTP_PASS
echo
read -rp "  Email expéditeur (FROM) : " MAILER_FROM
read -rp "  Nom expéditeur [TWV Planning] : " MAILER_FROM_NAME
MAILER_FROM_NAME=${MAILER_FROM_NAME:-TWV Planning}

# Discord (optionnel)
echo ""
read -rp "Discord webhook URL (optionnel, laisser vide pour ignorer) : " DISCORD_WEBHOOK

# Messenger transport
echo ""
read -rp "Transport Messenger (redis/doctrine) [redis] : " MESSENGER_TRANSPORT
MESSENGER_TRANSPORT=${MESSENGER_TRANSPORT:-redis}
if [[ "$MESSENGER_TRANSPORT" == "redis" ]]; then
    MESSENGER_DSN="redis://localhost:6379/messages"
else
    MESSENGER_DSN="doctrine://default"
fi

# Utilisateur admin
echo ""
info "Création du premier utilisateur administrateur"
read -rp "  Email admin : " ADMIN_EMAIL
[[ -z "$ADMIN_EMAIL" ]] && error "L'email admin est obligatoire"

read -rp "  Prénom : " ADMIN_PRENOM
[[ -z "$ADMIN_PRENOM" ]] && error "Le prénom est obligatoire"

read -rp "  Nom : " ADMIN_NOM
[[ -z "$ADMIN_NOM" ]] && error "Le nom est obligatoire"

read -rp "  Matricule : " ADMIN_MATRICULE
[[ -z "$ADMIN_MATRICULE" ]] && error "Le matricule est obligatoire"

while true; do
    read -rsp "  Mot de passe (min 8 caractères) : " ADMIN_PASSWORD
    echo
    if [[ ${#ADMIN_PASSWORD} -ge 8 ]]; then
        break
    fi
    warn "Le mot de passe doit faire au moins 8 caractères"
done

echo ""
read -rp "  Rôle (ROLE_ADMIN / ROLE_DEV) [ROLE_ADMIN] : " ADMIN_ROLE
ADMIN_ROLE=${ADMIN_ROLE:-ROLE_ADMIN}

read -rp "  Attribuer toutes les permissions ? [O/n] : " ADMIN_ALL_PERMS
ADMIN_ALL_PERMS=${ADMIN_ALL_PERMS:-O}

# Récap
echo ""
step "Récapitulatif"
echo "  Domaine         : $DOMAIN"
echo "  Dépôt Git       : $GIT_URL"
echo "  DB User         : $DB_USER"
echo "  DB Name         : $DB_NAME"
echo "  Email SSL       : $LE_EMAIL"
echo "  SMTP            : $SMTP_HOST:$SMTP_PORT"
echo "  FROM            : $MAILER_FROM ($MAILER_FROM_NAME)"
echo "  Messenger       : $MESSENGER_TRANSPORT"
echo "  Discord         : ${DISCORD_WEBHOOK:-non configuré}"
echo "  Admin           : $ADMIN_EMAIL ($ADMIN_PRENOM $ADMIN_NOM) - $ADMIN_ROLE"
echo ""

if ! confirm "Lancer l'installation avec ces paramètres ?"; then
    error "Installation annulée par l'utilisateur"
fi

# ============================================================
# MISE À JOUR SYSTÈME
# ============================================================

step "3/22 - Mise à jour du système"

export DEBIAN_FRONTEND=noninteractive
apt update && apt upgrade -y
log "Système mis à jour"

# ============================================================
# PAQUETS DE BASE
# ============================================================

step "4/22 - Installation des paquets de base"

apt install -y \
    curl wget git unzip zip acl \
    software-properties-common \
    ca-certificates lsb-release gnupg \
    ufw fail2ban

log "Paquets de base installés"

# ============================================================
# PHP 8.3
# ============================================================

step "5/22 - Installation de PHP $PHP_VERSION"

add-apt-repository ppa:ondrej/php -y
apt update

apt install -y \
    php${PHP_VERSION} \
    php${PHP_VERSION}-fpm \
    php${PHP_VERSION}-cli \
    php${PHP_VERSION}-mysql \
    php${PHP_VERSION}-xml \
    php${PHP_VERSION}-mbstring \
    php${PHP_VERSION}-curl \
    php${PHP_VERSION}-intl \
    php${PHP_VERSION}-zip \
    php${PHP_VERSION}-gd \
    php${PHP_VERSION}-redis \
    php${PHP_VERSION}-bcmath \
    php${PHP_VERSION}-iconv \
    php${PHP_VERSION}-ctype \
    php${PHP_VERSION}-opcache

log "PHP $PHP_VERSION installé : $(php -v | head -1)"

# ============================================================
# MARIADB
# ============================================================

step "6/22 - Installation de MariaDB"

apt install -y mariadb-server mariadb-client

systemctl enable mariadb
systemctl start mariadb

# Sécurisation automatisée (équivalent mysql_secure_installation)
mysql -u root <<SQLEOF
-- Supprimer les utilisateurs anonymes
DELETE FROM mysql.user WHERE User='';
-- Interdire le login root à distance
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');
-- Supprimer la base de test
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.db WHERE Db='test' OR Db='test\\_%';
-- Créer la base et l'utilisateur TWV
CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQLEOF

log "MariaDB installé, DB '$DB_NAME' et user '$DB_USER' créés"

# ============================================================
# REDIS
# ============================================================

step "7/22 - Installation de Redis"

apt install -y redis-server

systemctl enable redis-server
systemctl start redis-server

# Vérification
if redis-cli ping | grep -q "PONG"; then
    log "Redis installé et opérationnel"
else
    warn "Redis installé mais le ping a échoué"
fi

# ============================================================
# NGINX
# ============================================================

step "8/22 - Installation de Nginx"

apt install -y nginx

systemctl enable nginx

log "Nginx installé"

# ============================================================
# WKHTMLTOPDF
# ============================================================

step "9/22 - Installation de wkhtmltopdf"

apt install -y wkhtmltopdf xvfb libfontconfig1 libxrender1

log "wkhtmltopdf installé : $(wkhtmltopdf --version 2>/dev/null || echo 'OK')"

# ============================================================
# COMPOSER
# ============================================================

step "10/22 - Installation de Composer"

if [[ ! -f /usr/local/bin/composer ]]; then
    curl -sS https://getcomposer.org/installer | php
    mv composer.phar /usr/local/bin/composer
    chmod +x /usr/local/bin/composer
fi

log "Composer installé : $(composer --version 2>/dev/null | head -1)"

# ============================================================
# CLONE DU PROJET
# ============================================================

step "11/22 - Clonage du projet"

mkdir -p "$(dirname "$APP_DIR")"
git clone "$GIT_URL" "$APP_DIR"

log "Projet cloné dans $APP_DIR"

# ============================================================
# GÉNÉRATION .env.local
# ============================================================

step "12/22 - Génération du fichier .env.local"

# Détecter la version MariaDB
MARIADB_VERSION=$(mysql --version | grep -oP '\d+\.\d+\.\d+-MariaDB' || echo "11.4.0-MariaDB")

cat > "$APP_DIR/.env.local" <<ENVEOF
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=${APP_SECRET}

# Base de données
DATABASE_URL="mysql://${DB_USER}:${DB_PASS}@127.0.0.1:3306/${DB_NAME}?serverVersion=${MARIADB_VERSION}&charset=utf8mb4"

# Redis
REDIS_URL=redis://localhost:6379

# SMTP
SMTP_HOST=${SMTP_HOST}
SMTP_PORT=${SMTP_PORT}
SMTP_USER=${SMTP_USER}
SMTP_PASS=${SMTP_PASS}
MAILER_FROM=${MAILER_FROM}
MAILER_FROM_NAME="${MAILER_FROM_NAME}"

# QR Codes
QR_CODE_SECRET_KEY=${QR_SECRET}

# wkhtmltopdf
WKHTMLTOPDF_PATH=/usr/bin/wkhtmltopdf
WKHTMLTOIMAGE_PATH=/usr/bin/wkhtmltoimage

# URL publique
APP_URL=https://${DOMAIN}
APP_BASE_URL=https://${DOMAIN}
DEFAULT_URI=https://${DOMAIN}

# Messenger
MESSENGER_TRANSPORT_DSN=${MESSENGER_DSN}
ENVEOF

# Discord (optionnel)
if [[ -n "$DISCORD_WEBHOOK" ]]; then
    echo "" >> "$APP_DIR/.env.local"
    echo "# Discord" >> "$APP_DIR/.env.local"
    echo "DISCORD_WEBHOOK_URL=${DISCORD_WEBHOOK}" >> "$APP_DIR/.env.local"
fi

chmod 640 "$APP_DIR/.env.local"
chown ${APP_USER}:${APP_GROUP} "$APP_DIR/.env.local"

log ".env.local généré"

# ============================================================
# COMPOSER INSTALL
# ============================================================

step "13/22 - Installation des dépendances PHP"

cd "$APP_DIR"

# Composer nécessite HOME
export COMPOSER_HOME="/tmp/composer-home"
mkdir -p "$COMPOSER_HOME"

sudo -u ${APP_USER} -E composer install --no-dev --optimize-autoloader --no-interaction --working-dir="$APP_DIR"

log "Dépendances PHP installées"

# ============================================================
# ASSETS
# ============================================================

step "14/22 - Installation des assets"

cd "$APP_DIR"
sudo -u ${APP_USER} php bin/console importmap:install --env=prod --no-interaction 2>/dev/null || warn "importmap:install ignoré (commande peut ne pas exister)"
sudo -u ${APP_USER} php bin/console assets:install public --env=prod --no-interaction

log "Assets installés"

# ============================================================
# MIGRATIONS
# ============================================================

step "15/22 - Exécution des migrations"

cd "$APP_DIR"
sudo -u ${APP_USER} php bin/console doctrine:migrations:migrate --no-interaction --env=prod

log "Migrations exécutées"

# ============================================================
# CRÉATION UTILISATEUR ADMIN
# ============================================================

step "16/22 - Création de l'utilisateur administrateur"

cd "$APP_DIR"

# Construire les options de la commande
ADMIN_CMD_OPTS="--email=${ADMIN_EMAIL} --password=${ADMIN_PASSWORD} --prenom=${ADMIN_PRENOM} --nom=${ADMIN_NOM} --matricule=${ADMIN_MATRICULE} --role=${ADMIN_ROLE} --force"

if [[ "$ADMIN_ALL_PERMS" =~ ^[OoYy]$ ]]; then
    ADMIN_CMD_OPTS="${ADMIN_CMD_OPTS} --all-permissions"
fi

sudo -u ${APP_USER} php bin/console app:user:create-admin ${ADMIN_CMD_OPTS} --env=prod --no-interaction

log "Utilisateur admin créé : ${ADMIN_EMAIL} (${ADMIN_ROLE})"

# ============================================================
# CACHE
# ============================================================

step "17/22 - Cache Symfony"

cd "$APP_DIR"
sudo -u ${APP_USER} php bin/console cache:clear --env=prod --no-interaction
sudo -u ${APP_USER} php bin/console cache:warmup --env=prod --no-interaction

log "Cache vidé et préchauffé"

# ============================================================
# PERMISSIONS
# ============================================================

step "18/22 - Permissions"

chown -R ${APP_USER}:${APP_GROUP} "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 775 {} \;
find "$APP_DIR" -type f -exec chmod 664 {} \;
chmod +x "$APP_DIR/bin/console"
[[ -f "$APP_DIR/bin/phpunit" ]] && chmod +x "$APP_DIR/bin/phpunit"
[[ -d "$APP_DIR/deploy" ]] && chmod +x "$APP_DIR/deploy/"*.sh 2>/dev/null || true

# Dossiers d'écriture
mkdir -p "$APP_DIR/var" "$APP_DIR/public/uploads"
chmod -R 775 "$APP_DIR/var"
chmod -R 775 "$APP_DIR/public/uploads"

# ACLs
setfacl -R -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/var"
setfacl -dR -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/var"
setfacl -R -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/public/uploads"
setfacl -dR -m u:${APP_USER}:rwX -m g:${APP_GROUP}:rwX "$APP_DIR/public/uploads"

log "Permissions configurées (propriétaire: ${APP_USER}:${APP_GROUP})"

# ============================================================
# PHP-FPM CONFIG
# ============================================================

step "19/22 - Configuration PHP-FPM"

PHP_FPM_POOL="/etc/php/${PHP_VERSION}/fpm/pool.d/www.conf"
PHP_FPM_INI="/etc/php/${PHP_VERSION}/fpm/php.ini"

# Pool config
if [[ -f "$PHP_FPM_POOL" ]]; then
    sed -i 's/^pm = .*/pm = dynamic/' "$PHP_FPM_POOL"
    sed -i 's/^pm\.max_children = .*/pm.max_children = 15/' "$PHP_FPM_POOL"
    sed -i 's/^pm\.start_servers = .*/pm.start_servers = 5/' "$PHP_FPM_POOL"
    sed -i 's/^pm\.min_spare_servers = .*/pm.min_spare_servers = 3/' "$PHP_FPM_POOL"
    sed -i 's/^pm\.max_spare_servers = .*/pm.max_spare_servers = 10/' "$PHP_FPM_POOL"

    # Ajouter les valeurs PHP admin si absentes
    grep -q 'php_admin_value\[memory_limit\]' "$PHP_FPM_POOL" || echo 'php_admin_value[memory_limit] = 256M' >> "$PHP_FPM_POOL"
    grep -q 'php_admin_value\[upload_max_filesize\]' "$PHP_FPM_POOL" || echo 'php_admin_value[upload_max_filesize] = 20M' >> "$PHP_FPM_POOL"
    grep -q 'php_admin_value\[post_max_size\]' "$PHP_FPM_POOL" || echo 'php_admin_value[post_max_size] = 25M' >> "$PHP_FPM_POOL"
    grep -q 'php_admin_value\[max_execution_time\]' "$PHP_FPM_POOL" || echo 'php_admin_value[max_execution_time] = 120' >> "$PHP_FPM_POOL"
fi

# php.ini
if [[ -f "$PHP_FPM_INI" ]]; then
    sed -i 's/^;*date\.timezone =.*/date.timezone = Europe\/Paris/' "$PHP_FPM_INI"
    sed -i 's/^;*memory_limit =.*/memory_limit = 256M/' "$PHP_FPM_INI"
    sed -i 's/^;*upload_max_filesize =.*/upload_max_filesize = 20M/' "$PHP_FPM_INI"
    sed -i 's/^;*post_max_size =.*/post_max_size = 25M/' "$PHP_FPM_INI"
    sed -i 's/^;*max_execution_time =.*/max_execution_time = 120/' "$PHP_FPM_INI"
    sed -i 's/^;*opcache\.enable=.*/opcache.enable=1/' "$PHP_FPM_INI"
    sed -i 's/^;*opcache\.memory_consumption=.*/opcache.memory_consumption=128/' "$PHP_FPM_INI"
    sed -i 's/^;*opcache\.max_accelerated_files=.*/opcache.max_accelerated_files=10000/' "$PHP_FPM_INI"
fi

systemctl restart php${PHP_VERSION}-fpm

log "PHP-FPM configuré et redémarré"

# ============================================================
# NGINX VHOST + SSL
# ============================================================

step "20/22 - Configuration Nginx + SSL"

# Vhost HTTP (pour Certbot)
cat > /etc/nginx/sites-available/twv <<NGINXEOF
server {
    listen 80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;

    location / {
        try_files \$uri /index.php\$is_args\$args;
    }

    location ~ ^/index\\.php(/|$) {
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm.sock;
        fastcgi_split_path_info ^(.+\\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT \$realpath_root;
        fastcgi_read_timeout 120;
        internal;
    }

    location ~ \\.php$ {
        return 404;
    }

    # Cache assets statiques
    location ~* \\.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }

    client_max_body_size 20M;

    error_log /var/log/nginx/twv_error.log;
    access_log /var/log/nginx/twv_access.log;
}
NGINXEOF

# Activer le site
ln -sf /etc/nginx/sites-available/twv /etc/nginx/sites-enabled/twv
rm -f /etc/nginx/sites-enabled/default

nginx -t && systemctl reload nginx
log "Vhost Nginx configuré"

# SSL avec Certbot
apt install -y certbot python3-certbot-nginx

info "Lancement de Certbot pour ${DOMAIN}..."
if certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos --email "$LE_EMAIL" --redirect; then
    systemctl enable certbot.timer
    log "SSL configuré avec succès pour ${DOMAIN}"
else
    warn "Certbot a échoué. Vérifiez que le DNS de ${DOMAIN} pointe vers ce serveur."
    warn "Vous pourrez relancer manuellement : certbot --nginx -d ${DOMAIN}"
fi

# ============================================================
# MESSENGER WORKER (systemd)
# ============================================================

step "21/22 - Worker Messenger + Crons"

# Dossier de logs
mkdir -p "$LOG_DIR"
chown ${APP_USER}:${APP_GROUP} "$LOG_DIR"

# Service systemd
cp "$APP_DIR/deploy/messenger-worker.service" /etc/systemd/system/twv-messenger.service
systemctl daemon-reload
systemctl enable twv-messenger.service
systemctl start twv-messenger.service

log "Worker Messenger activé"

# ============================================================
# CRONTAB
# ============================================================

# Installer le crontab avec le bon PROJECT_DIR
CRON_TMP=$(mktemp)
cp "$APP_DIR/crontab" "$CRON_TMP"
sed -i "s|PROJECT_DIR=/chemin/vers/twvwebsite|PROJECT_DIR=${APP_DIR}|g" "$CRON_TMP"
crontab -u ${APP_USER} "$CRON_TMP"
rm -f "$CRON_TMP"

log "Crontab installé pour ${APP_USER}"

# ============================================================
# GIT BARE REPO (déploiement futur)
# ============================================================

step "22/22 - Dépôt Git bare pour déploiement"

mkdir -p "$GIT_BARE_DIR"
cd "$GIT_BARE_DIR"
git init --bare

# Hook post-receive
cp "$APP_DIR/deploy/post-receive" "$GIT_BARE_DIR/hooks/post-receive"
chmod +x "$GIT_BARE_DIR/hooks/post-receive"

# Propriété www-data
chown -R ${APP_USER}:${APP_GROUP} "$GIT_BARE_DIR"

log "Dépôt bare créé : $GIT_BARE_DIR"

# ============================================================
# FICHIER DE VERROUILLAGE
# ============================================================

echo "TWV Intranet installé le $(date '+%Y-%m-%d %H:%M:%S')" > "$LOCK_FILE"

# ============================================================
# VÉRIFICATION FINALE
# ============================================================

step "Vérification finale"

echo ""
ERRORS=0

check_service() {
    if systemctl is-active --quiet "$1" 2>/dev/null; then
        echo -e "  ${GREEN}[OK]${NC} $1"
    else
        echo -e "  ${RED}[KO]${NC} $1"
        ERRORS=$((ERRORS + 1))
    fi
}

echo "Services :"
check_service nginx
check_service "php${PHP_VERSION}-fpm"
check_service mariadb
check_service redis-server
check_service twv-messenger

echo ""
echo "Test HTTP :"
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" "http://${DOMAIN}" 2>/dev/null || echo "000")
if [[ "$HTTP_CODE" == "200" || "$HTTP_CODE" == "301" || "$HTTP_CODE" == "302" ]]; then
    echo -e "  ${GREEN}[OK]${NC} https://${DOMAIN} (HTTP $HTTP_CODE)"
else
    echo -e "  ${YELLOW}[??]${NC} https://${DOMAIN} (HTTP $HTTP_CODE) - vérifiez le DNS"
fi

echo ""
echo "Crontab :"
CRON_COUNT=$(crontab -u ${APP_USER} -l 2>/dev/null | grep -v '^#' | grep -v '^$' | grep -c 'bin/console' || echo "0")
echo -e "  ${GREEN}[OK]${NC} ${CRON_COUNT} tâches cron installées"

# ============================================================
# RÉSUMÉ FINAL
# ============================================================

step "Installation terminée !"

echo -e "${GREEN}╔══════════════════════════════════════════════════════╗${NC}"
echo -e "${GREEN}║           TWV Intranet - Installation OK             ║${NC}"
echo -e "${GREEN}╚══════════════════════════════════════════════════════╝${NC}"
echo ""
echo "  URL du site       : https://${DOMAIN}"
echo "  Répertoire app    : ${APP_DIR}"
echo "  Dépôt Git bare    : ${GIT_BARE_DIR}"
echo "  Admin             : ${ADMIN_EMAIL} (${ADMIN_PRENOM} ${ADMIN_NOM}) - ${ADMIN_ROLE}"
echo "  DB                : ${DB_NAME} (MariaDB ${MARIADB_VERSION})"
echo "  Logs Messenger    : ${LOG_DIR}/messenger.log"
echo "  Logs Nginx        : /var/log/nginx/twv_error.log"
echo ""
echo -e "${CYAN}Pour ajouter le remote Git sur votre machine locale :${NC}"
echo "  git remote add prod www-data@$(hostname -I | awk '{print $1}'):${GIT_BARE_DIR}"
echo "  git push prod master"
echo ""
echo -e "${CYAN}Commandes utiles :${NC}"
echo "  cd ${APP_DIR}"
echo "  sudo -u www-data php bin/console cache:clear --env=prod"
echo "  sudo -u www-data php bin/console doctrine:migrations:migrate --no-interaction"
echo "  sudo systemctl restart twv-messenger"
echo "  sudo systemctl restart php${PHP_VERSION}-fpm"
echo "  sudo systemctl restart nginx"
echo "  tail -f ${LOG_DIR}/messenger.log"
echo "  tail -f ${APP_DIR}/var/log/prod.log"
echo "  tail -f /var/log/nginx/twv_error.log"
echo ""

if [[ $ERRORS -gt 0 ]]; then
    warn "$ERRORS service(s) en erreur. Vérifiez les logs ci-dessus."
    exit 1
fi

log "Tous les services sont opérationnels. Bonne utilisation !"
