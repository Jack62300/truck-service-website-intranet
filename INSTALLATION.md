# Installation TWV Intranet - Serveur Linux

Guide complet pour installer le projet sur un nouveau serveur Linux (Ubuntu/Debian).

---

## 1. Pré-requis Serveur

### Système d'exploitation

- Ubuntu 22.04+ LTS ou Debian 12+
- Accès root ou sudo
- 2 Go RAM minimum (4 Go recommandé)
- 10 Go d'espace disque minimum

### Mise à jour du système

```bash
sudo apt update && sudo apt upgrade -y
```

---

## 2. Installation des paquets système

### Paquets de base

```bash
sudo apt install -y \
  curl wget git unzip zip acl \
  software-properties-common \
  ca-certificates lsb-release gnupg
```

### PHP 8.3

```bash
# Ajouter le dépôt PHP
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# Installer PHP et extensions requises
sudo apt install -y \
  php8.3 \
  php8.3-fpm \
  php8.3-cli \
  php8.3-mysql \
  php8.3-xml \
  php8.3-mbstring \
  php8.3-curl \
  php8.3-intl \
  php8.3-zip \
  php8.3-gd \
  php8.3-redis \
  php8.3-bcmath \
  php8.3-iconv \
  php8.3-ctype \
  php8.3-opcache
```

### MariaDB

```bash
sudo apt install -y mariadb-server mariadb-client

# Sécuriser l'installation
sudo mysql_secure_installation

# Créer la base et l'utilisateur
sudo mysql -u root -p <<EOF
CREATE DATABASE twvwebsite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'twv_user'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_FORT';
GRANT ALL PRIVILEGES ON twvwebsite.* TO 'twv_user'@'localhost';
FLUSH PRIVILEGES;
EOF
```

### Redis

```bash
sudo apt install -y redis-server

# Activer au démarrage
sudo systemctl enable redis-server
sudo systemctl start redis-server

# Vérifier
redis-cli ping
# Doit répondre PONG
```

### Nginx

```bash
sudo apt install -y nginx

# Activer au démarrage
sudo systemctl enable nginx
```

### wkhtmltopdf (génération PDF)

```bash
sudo apt install -y wkhtmltopdf xvfb libfontconfig1 libxrender1
```

### Composer (gestionnaire de dépendances PHP)

```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

---

## 3. Configuration Nginx

```bash
sudo nano /etc/nginx/sites-available/twv
```

Contenu :

```nginx
server {
    listen 80;
    server_name votre-domaine.fr;
    root /var/www/app/twv/twvparkintranet/public;

    # Redirection HTTPS (activer après Certbot)
    # return 301 https://$server_name$request_uri;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;

        # Timeout pour les requêtes longues (PDF, exports)
        fastcgi_read_timeout 120;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }

    # Cache assets statiques
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }

    # Taille max upload (pièces jointes email, avatars)
    client_max_body_size 20M;

    error_log /var/log/nginx/twv_error.log;
    access_log /var/log/nginx/twv_access.log;
}
```

Activer le site :

```bash
sudo ln -s /etc/nginx/sites-available/twv /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx
```

---

## 4. SSL / HTTPS (Certbot)

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d votre-domaine.fr

# Renouvellement automatique (déjà configuré par certbot)
sudo systemctl enable certbot.timer
```

---

## 5. Configuration PHP-FPM

```bash
sudo nano /etc/php/8.3/fpm/pool.d/www.conf
```

Modifier/vérifier :

```ini
user = www-data
group = www-data

pm = dynamic
pm.max_children = 15
pm.start_servers = 5
pm.min_spare_servers = 3
pm.max_spare_servers = 10

php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 20M
php_admin_value[post_max_size] = 25M
php_admin_value[max_execution_time] = 120
```

```bash
sudo nano /etc/php/8.3/fpm/php.ini
```

Modifier :

```ini
date.timezone = Europe/Paris
memory_limit = 256M
upload_max_filesize = 20M
post_max_size = 25M
max_execution_time = 120
opcache.enable = 1
opcache.memory_consumption = 128
opcache.max_accelerated_files = 10000
```

```bash
sudo systemctl restart php8.3-fpm
```

---

## 6. Déploiement du projet

### Créer l'utilisateur et le répertoire

```bash
# Créer l'utilisateur applicatif
sudo adduser jack
sudo usermod -aG www-data jack

# Créer le répertoire
sudo mkdir -p /var/www/app/twv/twvparkintranet
sudo chown jack:www-data /var/www/app/twv/twvparkintranet
```

### Cloner le projet

```bash
sudo -u jack git clone VOTRE_DEPOT_GIT /var/www/app/twv/twvparkintranet
cd /var/www/app/twv/twvparkintranet
```

### Configurer le fichier .env.local

```bash
sudo -u jack nano /var/www/app/twv/twvparkintranet/.env.local
```

Contenu (adapter les valeurs) :

```env
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=GENERER_UNE_CLE_SECRETE_64_CHARS

# Base de données
DATABASE_URL="mysql://twv_user:MOT_DE_PASSE_FORT@127.0.0.1:3306/twvwebsite?serverVersion=11.8.3-MariaDB&charset=utf8mb4"

# Redis
REDIS_URL=redis://localhost:6379

# SMTP
SMTP_HOST=votre-smtp.fr
SMTP_PORT=587
SMTP_USER=contact@votre-domaine.fr
SMTP_PASS=MOT_DE_PASSE_SMTP
MAILER_FROM=contact@votre-domaine.fr
MAILER_FROM_NAME="TWV Planning"

# Mercure (optionnel - le polling fonctionne sans)
MERCURE_JWT_SECRET=GENERER_UNE_CLE_SECRETE_MERCURE

# QR Codes
QR_CODE_SECRET_KEY=GENERER_UNE_CLE_64_CHARS_MINIMUM

# wkhtmltopdf (chemin Linux)
WKHTMLTOPDF_PATH=/usr/bin/wkhtmltopdf
WKHTMLTOIMAGE_PATH=/usr/bin/wkhtmltoimage

# URL publique
APP_URL=https://votre-domaine.fr
APP_BASE_URL=https://votre-domaine.fr
DEFAULT_URI=https://votre-domaine.fr

# Messenger (utiliser doctrine en prod si pas de Redis worker)
MESSENGER_TRANSPORT_DSN=doctrine://default

# Discord (optionnel)
DISCORD_WEBHOOK_URL=https://discord.com/api/webhooks/VOTRE_WEBHOOK
```

### Installer les dépendances et construire

```bash
cd /var/www/app/twv/twvparkintranet

# Installer les dépendances PHP
sudo -u jack composer install --no-dev --optimize-autoloader --no-interaction

# Installer les assets frontend
sudo -u jack php bin/console importmap:install
sudo -u jack php bin/console assets:install public

# Créer la base de données et exécuter les migrations
sudo -u jack php bin/console doctrine:migrations:migrate --no-interaction

# Vider le cache
sudo -u jack php bin/console cache:clear --env=prod

# Préchauffer le cache
sudo -u jack php bin/console cache:warmup --env=prod
```

### Permissions

```bash
cd /var/www/app/twv/twvparkintranet

sudo chown -R jack:www-data .
sudo find . -type d -exec chmod 775 {} \;
sudo find . -type f -exec chmod 664 {} \;
sudo chmod +x bin/console
sudo chmod -R 775 var/
sudo chmod -R 775 public/uploads/

# ACLs pour www-data
sudo setfacl -R -m u:www-data:rwX -m g:www-data:rwX var/
sudo setfacl -dR -m u:www-data:rwX -m g:www-data:rwX var/
```

---

## 7. Dépôt Git bare (déploiement automatique via git push)

```bash
# Créer le dépôt bare
sudo mkdir -p /srv/git/twvparkintranet.git
cd /srv/git/twvparkintranet.git
sudo git init --bare
sudo chown -R jack:jack /srv/git/twvparkintranet.git

# Installer le hook post-receive
sudo cp /var/www/app/twv/twvparkintranet/deploy/post-receive /srv/git/twvparkintranet.git/hooks/post-receive
sudo chmod +x /srv/git/twvparkintranet.git/hooks/post-receive
sudo chown jack:jack /srv/git/twvparkintranet.git/hooks/post-receive
```

Depuis votre machine locale, ajouter le remote :

```bash
git remote add prod jack@VOTRE_IP:/srv/git/twvparkintranet.git
git push prod master
```

---

## 8. Messenger Worker (traitement asynchrone)

```bash
# Créer le dossier de logs
sudo mkdir -p /var/log/twvparkintranet
sudo chown www-data:www-data /var/log/twvparkintranet

# Installer le service systemd
sudo cp /var/www/app/twv/twvparkintranet/deploy/messenger-worker.service /etc/systemd/system/twv-messenger.service
sudo systemctl daemon-reload
sudo systemctl enable twv-messenger.service
sudo systemctl start twv-messenger.service

# Vérifier le statut
sudo systemctl status twv-messenger.service
```

---

## 9. Tâches CRON

```bash
# Éditer le crontab du fichier fourni
cp /var/www/app/twv/twvparkintranet/crontab /tmp/twv-crontab

# Modifier PROJECT_DIR dans le fichier
sed -i 's|PROJECT_DIR=/chemin/vers/twvwebsite|PROJECT_DIR=/var/www/app/twv/twvparkintranet|g' /tmp/twv-crontab

# Installer
crontab /tmp/twv-crontab

# Vérifier
crontab -l
```

### Tâches actives

| Fréquence | Commande | Description |
|-----------|----------|-------------|
| `*/15 * * * *` | `app:check-key-loans` | Alerte clefs non rendues |
| `*/30 * * * *` | `app:key:notify-overdue` | Notification clefs en retard |
| `*/5 * * * *` | `app:tasks:watch` | Surveillance des tâches |
| `0 5 * * *` | `app:generate-task-runs DAY` | Génération tâches jour |
| `0 17 * * *` | `app:generate-task-runs NIGHT` | Génération tâches nuit |
| `*/10 * * * *` | `app:check-inactivity` | Surveillance inactivité |
| `0 2 * * *` | `app:incident:retention:purge` | Purge RGPD incidents |
| `0 3 * * *` | `app:mainlog:retention:purge` | Purge RGPD main courante |
| `0 1 * * *` | Compression logs > 30j | Maintenance logs |
| `0 4 * * 0` | Suppression logs > 90j | Nettoyage logs |

---

## 10. Sauvegarde base de données (optionnel)

```bash
# Créer le dossier de backup
sudo mkdir -p /backup/twv
sudo chown jack:jack /backup/twv

# Ajouter au crontab
# 0 0 * * * mysqldump -u twv_user -pMOT_DE_PASSE twvwebsite | gzip > /backup/twv/twv-$(date +\%Y\%m\%d).sql.gz 2>&1
# 0 5 * * 0 find /backup/twv -name "*.sql.gz" -mtime +30 -delete
```

---

## 11. Mercure Hub (optionnel - notifications temps réel)

Sans Mercure, le système utilise un polling AJAX toutes les 5 secondes (fonctionne correctement).

Si vous souhaitez du vrai temps réel :

```bash
# Télécharger Mercure
wget https://github.com/dunglas/mercure/releases/latest/download/mercure_Linux_x86_64.tar.gz
tar -xzf mercure_Linux_x86_64.tar.gz
sudo mv mercure /usr/local/bin/

# Créer le service systemd
sudo nano /etc/systemd/system/mercure.service
```

```ini
[Unit]
Description=Mercure Hub
After=network.target

[Service]
Type=simple
ExecStart=/usr/local/bin/mercure run \
  --jwt-key='VOTRE_MERCURE_JWT_SECRET' \
  --addr=':3000' \
  --cors-allowed-origins='https://votre-domaine.fr'
Restart=always

[Install]
WantedBy=multi-user.target
```

```bash
sudo systemctl daemon-reload
sudo systemctl enable mercure
sudo systemctl start mercure
```

Puis mettre à jour `.env.local` :

```env
MERCURE_URL=http://localhost:3000/.well-known/mercure
MERCURE_PUBLIC_URL=https://votre-domaine.fr/.well-known/mercure
```

Et ajouter le proxy dans Nginx :

```nginx
location /.well-known/mercure {
    proxy_pass http://localhost:3000;
    proxy_read_timeout 24h;
    proxy_http_version 1.1;
    proxy_set_header Connection "";
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Host $host;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

---

## 12. Résumé des services

| Service | Port | Obligatoire |
|---------|------|-------------|
| Nginx | 80/443 | Oui |
| PHP-FPM 8.3 | socket | Oui |
| MariaDB | 3306 | Oui |
| Redis | 6379 | Oui |
| Mercure | 3000 | Non (polling en fallback) |

### Vérification finale

```bash
# Tous les services tournent ?
sudo systemctl status nginx
sudo systemctl status php8.3-fpm
sudo systemctl status mariadb
sudo systemctl status redis-server
sudo systemctl status twv-messenger

# Le site répond ?
curl -I https://votre-domaine.fr

# Les crons sont installés ?
crontab -l

# Les logs sont accessibles ?
ls -la /var/log/twvparkintranet/
```

---

## 13. Commandes utiles

```bash
cd /var/www/app/twv/twvparkintranet

# Vider le cache
php bin/console cache:clear --env=prod

# Exécuter une migration
php bin/console doctrine:migrations:migrate --no-interaction

# Créer un utilisateur admin
php bin/console app:create-user

# Voir les routes
php bin/console debug:router

# Voir les logs du worker
tail -f /var/log/twvparkintranet/messenger.log

# Voir les logs applicatifs
tail -f var/log/prod.log

# Relancer le worker après un déploiement
sudo systemctl restart twv-messenger
```
