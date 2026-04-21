# TWV Intranet Platform

> Plateforme intranet complète pour la gestion opérationnelle d'une entreprise de sécurité et de transport.  
> Full-featured intranet platform for operational management of a security and transport company.

---

## Français

### Présentation

TWV Intranet est une application web développée avec **Symfony 7.4** destinée à centraliser et automatiser les opérations d'une entreprise de sécurité et de transport. Elle couvre la gestion des rondes de patrouille, la planification des équipes, le suivi des clés, les rapports d'incidents, les notifications push, la gestion du parking et bien plus.

### Fonctionnalités principales

- **Sécurité & Authentification** — Double authentification obligatoire (2FA via Google Authenticator), système de permissions atomiques (80+ droits granulaires), journal d'actions complet
- **Rondes & Patrouilles** — Création de circuits avec checkpoints GPS/QR, suivi d'exécution en temps réel, alertes rondes manquées, génération de rapports PDF
- **Planification** — Calendrier visuel des équipes, gestion des binômes/trinômes, export PDF et ICS, notifications e-mail, statistiques
- **Gestion des clés** — Système de prêt/retour avec photos, alertes de retard (configurable), historique complet
- **Tâches & Main courante** — Tableau de bord des tâches, génération automatique quotidienne, templates avec règles d'exécution, notifications
- **Incidents & Contrôles** — Rapports d'incidents avec photos, contrôles véhicules/vélos, contrôle des équipements incendie, suivi des consommables
- **Parking** — Plan de stationnement interactif, tarification, compteurs, suivi des places
- **Notifications** — Push Firebase/FCM, e-mail (SMTP), alertes internes, bouton SOS/panique
- **Administration** — Chat admin, gestion des e-mails, caisse enregistreuse, clôture comptable, gestion des congés avec soldes
- **Multi-secteurs** — Exploitation et Sécurité avec espaces séparés

### Stack technique

| Composant | Version |
|-----------|---------|
| PHP | 8.2+ |
| Symfony | 7.4 |
| Doctrine ORM | 3.5 |
| MySQL / MariaDB | 8.0+ / 10.6+ |
| Redis | 7+ |
| Mercure (temps réel) | 0.7 |
| Firebase FCM (push) | — |
| wkhtmltopdf (PDF) | — |

**Bundles clés :** Scheb 2FA, Lexik JWT, VichUploader, DomPDF, KnpSnappy, Endroid QR Code, Stimulus UX, Turbo, Tattali Calendar, Symfony Messenger, Symfony Mercure.

### Prérequis

- PHP 8.2+ avec les extensions : `intl`, `gd`, `pdo_mysql`, `redis`, `zip`, `mbstring`, `xml`
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ ou MariaDB 10.6+
- Redis 7+
- wkhtmltopdf (pour la génération de PDF)
- Un serveur Mercure (pour les notifications temps réel)

### Installation

```bash
# 1. Cloner le dépôt
git clone https://github.com/Jack62300/truck-service-website-intranet.git
cd truck-service-website-intranet

# 2. Installer les dépendances PHP
composer install

# 3. Installer les dépendances JS
npm install && npm run build

# 4. Configurer l'environnement
cp .env .env.local
# Éditer .env.local avec vos valeurs (BDD, SMTP, clés Firebase, etc.)

# 5. Générer les clés JWT
php bin/console lexik:jwt:generate-keypair

# 6. Créer la base de données et appliquer les migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 7. Créer le premier utilisateur admin
php bin/console app:create-user

# 8. Lancer le serveur de développement
symfony server:start
```

### Variables d'environnement importantes

Copier `.env` vers `.env.local` et renseigner :

| Variable | Description |
|----------|-------------|
| `APP_SECRET` | Clé secrète Symfony (32 chars hex) |
| `DATABASE_URL` | DSN de connexion MySQL/MariaDB |
| `MAILER_DSN` | Configuration SMTP |
| `MERCURE_JWT_SECRET` | Secret JWT pour Mercure |
| `QR_CODE_SECRET_KEY` | Clé secrète QR codes (64 chars min) |
| `JWT_PASSPHRASE` | Passphrase des clés JWT |
| `EMERGENCY_API_TOKEN` | Token API alertes d'urgence |
| `DISCORD_WEBHOOK_URL` | Webhook Discord pour les alertes SOS |
| `WKHTMLTOPDF_PATH` | Chemin vers wkhtmltopdf |

### Structure du projet

```
src/
├── Controller/       # 90+ contrôleurs web et API
├── Admin/            # Contrôleurs d'administration
├── Api/              # Endpoints REST
├── Entity/           # 100+ entités Doctrine
├── Repository/       # Repositories personnalisés
├── Service/          # 60+ services métier
├── Command/          # 18 commandes CLI (cron, maintenance)
├── Security/         # Système de permissions
├── EventSubscriber/  # Abonnements événements (2FA, etc.)
├── Message/          # Messages asynchrones
└── MessageHandler/   # Traitement des files
```

### Tâches cron recommandées

```bash
# Vérification des clés en retard (toutes les 15 min)
*/15 * * * * php bin/console app:check-key-loans

# Surveillance des tâches (toutes les 5 min)
*/5 * * * * php bin/console app:watch-tasks

# Génération quotidienne des tâches (chaque jour à 00:00)
0 0 * * * php bin/console app:generate-daily-tasks

# Vérification d'inactivité (toutes les minutes)
* * * * * php bin/console app:check-inactivity
```

---

## English

### Overview

TWV Intranet is a web application built with **Symfony 7.4** designed to centralize and automate the operations of a security and transport company. It covers patrol round management, team scheduling, key tracking, incident reports, push notifications, parking management, and much more.

### Key Features

- **Security & Authentication** — Mandatory two-factor authentication (2FA via Google Authenticator), atomic permission system (80+ granular rights), comprehensive action log
- **Patrols & Rounds** — Route creation with GPS/QR checkpoints, real-time execution tracking, missed round alerts, PDF report generation
- **Shift Planning** — Visual team calendar, multi-agent shifts, PDF and ICS export, email notifications, statistics
- **Key Management** — Lending/return system with photos, configurable overdue alerts, full history
- **Tasks & Activity Log** — Task board, automatic daily task generation, templates with execution policies, notifications
- **Incidents & Inspections** — Incident reports with photos, vehicle/bike inspections, fire equipment control, consumable tracking
- **Parking** — Interactive parking plan, pricing management, counters, spot tracking
- **Notifications** — Firebase/FCM push, email (SMTP), internal alerts, SOS/panic button
- **Administration** — Admin chat, email management, cash register, accounting closure, time-off management with balances
- **Multi-sector** — Operations and Security divisions with separate workspaces

### Tech Stack

| Component | Version |
|-----------|---------|
| PHP | 8.2+ |
| Symfony | 7.4 |
| Doctrine ORM | 3.5 |
| MySQL / MariaDB | 8.0+ / 10.6+ |
| Redis | 7+ |
| Mercure (real-time) | 0.7 |
| Firebase FCM (push) | — |
| wkhtmltopdf (PDF) | — |

**Key bundles:** Scheb 2FA, Lexik JWT, VichUploader, DomPDF, KnpSnappy, Endroid QR Code, Stimulus UX, Turbo, Tattali Calendar, Symfony Messenger, Symfony Mercure.

### Requirements

- PHP 8.2+ with extensions: `intl`, `gd`, `pdo_mysql`, `redis`, `zip`, `mbstring`, `xml`
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ or MariaDB 10.6+
- Redis 7+
- wkhtmltopdf (for PDF generation)
- A Mercure server (for real-time notifications)

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/Jack62300/truck-service-website-intranet.git
cd truck-service-website-intranet

# 2. Install PHP dependencies
composer install

# 3. Install JS dependencies
npm install && npm run build

# 4. Configure the environment
cp .env .env.local
# Edit .env.local with your values (DB, SMTP, Firebase keys, etc.)

# 5. Generate JWT keys
php bin/console lexik:jwt:generate-keypair

# 6. Create database and run migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 7. Create the first admin user
php bin/console app:create-user

# 8. Start the development server
symfony server:start
```

### Key Environment Variables

Copy `.env` to `.env.local` and fill in:

| Variable | Description |
|----------|-------------|
| `APP_SECRET` | Symfony secret key (32 hex chars) |
| `DATABASE_URL` | MySQL/MariaDB connection DSN |
| `MAILER_DSN` | SMTP configuration |
| `MERCURE_JWT_SECRET` | Mercure JWT secret |
| `QR_CODE_SECRET_KEY` | QR code secret key (64 chars min) |
| `JWT_PASSPHRASE` | JWT keypair passphrase |
| `EMERGENCY_API_TOKEN` | Emergency alert API token |
| `DISCORD_WEBHOOK_URL` | Discord webhook for SOS alerts |
| `WKHTMLTOPDF_PATH` | Path to wkhtmltopdf binary |

### Project Structure

```
src/
├── Controller/       # 90+ web and API controllers
├── Admin/            # Administration controllers
├── Api/              # REST endpoints
├── Entity/           # 100+ Doctrine entities
├── Repository/       # Custom repositories
├── Service/          # 60+ business logic services
├── Command/          # 18 CLI commands (cron, maintenance)
├── Security/         # Permission system
├── EventSubscriber/  # Event subscriptions (2FA, etc.)
├── Message/          # Async messages
└── MessageHandler/   # Queue processing
```

### Recommended Cron Jobs

```bash
# Check overdue key loans (every 15 min)
*/15 * * * * php bin/console app:check-key-loans

# Watch tasks (every 5 min)
*/5 * * * * php bin/console app:watch-tasks

# Daily task generation (every day at 00:00)
0 0 * * * php bin/console app:generate-daily-tasks

# Inactivity check (every minute)
* * * * * php bin/console app:check-inactivity
```

### License

This project is licensed under the **PolyForm Noncommercial License 1.0.0**.

- **Usage libre** pour tout usage non commercial (personnel, académique, associatif, recherche)
- **Free to use** for any non-commercial purpose (personal, academic, non-profit, research)
- **L'usage commercial est interdit** sans autorisation écrite explicite de l'auteur
- **Commercial use is prohibited** without explicit written permission from the author

See the [LICENSE](./LICENSE) file for full terms.

© 2024 TWV Security — Jack Oneill
