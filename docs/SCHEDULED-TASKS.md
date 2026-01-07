# Tâches Planifiées - TWV Platform

## 📋 Vue d'ensemble

TWV Platform nécessite **10 tâches planifiées** (CRON jobs) pour fonctionner optimalement. Ce document explique chaque tâche, sa fréquence et son importance.

---

## 🔑 Gestion des Clefs

### 1. **Vérification des Prêts de Clefs**
- **Commande**: `php bin/console app:check-key-loans`
- **Fréquence**: **Toutes les 15 minutes** (`*/15 * * * *`)
- **Description**: Vérifie les prêts de clefs actifs (non retournés) et envoie un email d'alerte si la durée dépasse 1 heure
- **Email**: Envoyé à `KEY_LOAN_ALERT_EMAIL` (défini dans `.env`)
- **Importance**: 🔴 **CRITIQUE** - Sécurité et gestion des accès

### 2. **Notification Clefs en Retard** *(LEGACY)*
- **Commande**: `php bin/console app:key:notify-overdue`
- **Fréquence**: **Toutes les 30 minutes** (`*/30 * * * *`)
- **Description**: Ancienne version de la vérification des clefs
- **Importance**: 🟡 **OPTIONNEL** - Peut-être redondant avec #1
- **TODO**: Vérifier si cette commande peut être désactivée

---

## 📋 Gestion des Tâches

### 3. **Surveillance des Tâches**
- **Commande**: `php bin/console app:tasks:watch`
- **Fréquence**: **Toutes les 5 minutes** (`*/5 * * * *`)
- **Description**:
  - Vérifie les tâches planifiées
  - Envoie des notifications aux agents
  - Marque les tâches comme "NON FAIT" si dépassées
- **Importance**: 🔴 **CRITIQUE** - Cœur du système de gestion des rondes

### 4. **Génération des Tâches (Équipe de Jour)**
- **Commande**: `php bin/console app:generate-task-runs DAY`
- **Fréquence**: **Tous les jours à 06:00** (`0 6 * * *`)
- **Description**: Génère toutes les tâches planifiées pour l'équipe de jour (shift DAY)
- **Importance**: 🔴 **CRITIQUE** - Sans cela, aucune tâche de jour n'est générée

### 5. **Génération des Tâches (Équipe de Nuit)**
- **Commande**: `php bin/console app:generate-task-runs NIGHT`
- **Fréquence**: **Tous les jours à 18:00** (`0 18 * * *`)
- **Description**: Génère toutes les tâches planifiées pour l'équipe de nuit (shift NIGHT)
- **Importance**: 🔴 **CRITIQUE** - Sans cela, aucune tâche de nuit n'est générée

---

## 📅 Planning

### 6. **Envoi du Planning Hebdomadaire**
- **Commande**: `php bin/console planning:send:weekly`
- **Fréquence**: **Tous les lundis à 07:00** (`0 7 * * 1`)
- **Description**: Envoie par email le planning PDF de la semaine à chaque agent
- **Importance**: 🟡 **IMPORTANT** - Confort des agents

---

## 🗑️ Purge RGPD

### 7. **Suppression des Incidents Anciens**
- **Commande**: `php bin/console app:incident:retention:purge`
- **Fréquence**: **Tous les jours à 02:00** (`0 2 * * *`)
- **Description**: Supprime définitivement les rapports d'incidents arrivés à échéance RGPD
- **Rétention**: Configurable (par défaut X années)
- **Importance**: 🔴 **CRITIQUE** - Conformité RGPD obligatoire

### 8. **Suppression des Mains Courantes Anciennes**
- **Commande**: `php bin/console app:mainlog:retention:purge`
- **Fréquence**: **Tous les jours à 03:00** (`0 3 * * *`)
- **Description**: Supprime définitivement les mains courantes clôturées après X années
- **Rétention**: Configurable (par défaut X années)
- **Importance**: 🔴 **CRITIQUE** - Conformité RGPD obligatoire

---

## 🔍 Surveillance

### 9. **Vérification de l'Inactivité**
- **Commande**: `php bin/console app:check-inactivity`
- **Fréquence**: **Toutes les 10 minutes** (`*/10 * * * *`)
- **Description**: Vérifie si le site est actif et déclenche une alerte en cas d'inactivité prolongée
- **Importance**: 🟢 **UTILE** - Monitoring proactif

---

## 🧹 Maintenance (Optionnel)

### 10. **Rotation des Logs**
- **Commande**: `find var/log -name "*.log" -type f -mtime +30 -exec gzip {} \;`
- **Fréquence**: **Tous les jours à 01:00** (`0 1 * * *`)
- **Description**: Compresse les logs de plus de 30 jours
- **Importance**: 🟢 **UTILE** - Économie d'espace disque

### 11. **Nettoyage des Logs Compressés**
- **Commande**: `find var/log -name "*.log.gz" -type f -mtime +90 -delete`
- **Fréquence**: **Tous les dimanches à 04:00** (`0 4 * * 0`)
- **Description**: Supprime les logs compressés de plus de 90 jours
- **Importance**: 🟢 **UTILE** - Économie d'espace disque

---

## 📊 Résumé par Priorité

| Priorité | Tâches | Conséquence si désactivé |
|----------|--------|--------------------------|
| 🔴 **CRITIQUE** | 6 tâches | ❌ **Dysfonctionnement majeur** |
| 🟡 **IMPORTANT** | 2 tâches | ⚠️ **Dégradation de l'expérience** |
| 🟢 **UTILE** | 3 tâches | ℹ️ **Impact mineur** |

### Tâches CRITIQUES (à activer en priorité)
1. ✅ `app:check-key-loans` - Sécurité des clefs
2. ✅ `app:tasks:watch` - Surveillance des rondes
3. ✅ `app:generate-task-runs DAY` - Tâches de jour
4. ✅ `app:generate-task-runs NIGHT` - Tâches de nuit
5. ✅ `app:incident:retention:purge` - RGPD incidents
6. ✅ `app:mainlog:retention:purge` - RGPD mains courantes

---

## 🚀 Installation

### Sur Linux / macOS

```bash
# 1. Éditer le fichier crontab
nano crontab

# 2. Modifier PROJECT_DIR et MAILTO
# PROJECT_DIR=/var/www/twvwebsite
# MAILTO=admin@twv.com

# 3. Installer les tâches
crontab crontab

# 4. Vérifier l'installation
crontab -l
```

### Sur Windows

**Méthode 1: Script PowerShell (Recommandé)**
```powershell
# 1. Ouvrir PowerShell en Administrateur
# 2. Éditer le script
notepad create-windows-tasks.ps1

# 3. Modifier les chemins
$phpPath = "C:\wamp64\bin\php\php8.3.6\php.exe"
$projectPath = "C:\twvwebsite"

# 4. Exécuter le script
.\create-windows-tasks.ps1
```

**Méthode 2: Planificateur de tâches manuel**
1. Ouvrir `taskschd.msc`
2. Créer une tâche de base
3. Suivre les instructions dans `docs/CRON-SETUP.md`

### Sur Scalingo (Production)

**Option 1: Service Externe (Recommandé)**
1. Créer un compte sur https://cron-job.org
2. Ajouter chaque commande comme endpoint HTTP
3. Configurer la fréquence

**Option 2: GitHub Actions**
```yaml
# .github/workflows/scheduled-tasks.yml
name: Scheduled Tasks
on:
  schedule:
    - cron: '*/15 * * * *'  # Toutes les 15 minutes

jobs:
  check-key-loans:
    runs-on: ubuntu-latest
    steps:
      - name: Execute command
        run: |
          scalingo --app twvwebsite run php bin/console app:check-key-loans
```

**Option 3: Scalingo Scheduler (Si disponible)**
```bash
scalingo --app twvwebsite cron-tasks add "*/15 * * * * php bin/console app:check-key-loans"
```

---

## 🧪 Tests

### Test Manuel d'une Commande
```bash
# Exécution en mode verbose
php bin/console app:check-key-loans -v

# Avec sortie détaillée
php bin/console app:check-key-loans -vvv

# Test avec simulation (si supporté)
php bin/console app:incident:retention:purge --dry-run
```

### Vérifier les Logs
```bash
# Logs en temps réel
tail -f /var/log/twv-*.log

# Rechercher les erreurs
grep ERROR /var/log/twv-*.log

# Dernières 100 lignes
tail -100 /var/log/twv-key-loans.log
```

### Tester le CRON
```bash
# Forcer l'exécution immédiate (Linux)
run-parts --test /etc/cron.d/

# Vérifier les logs CRON système
grep CRON /var/log/syslog
```

---

## 🐛 Dépannage

### Problème: Les tâches ne s'exécutent pas

**Vérifications**:
```bash
# 1. Vérifier que le CRON est actif
systemctl status cron

# 2. Vérifier les permissions
ls -la /var/log/twv-*.log

# 3. Vérifier le PATH
which php

# 4. Tester manuellement
cd /chemin/vers/twvwebsite
php bin/console app:check-key-loans
```

### Problème: Erreur "Command not found"

**Solution**: Spécifier le chemin complet de PHP
```bash
# Au lieu de:
php bin/console app:check-key-loans

# Utiliser:
/usr/bin/php bin/console app:check-key-loans
```

### Problème: Emails non envoyés

**Vérifications**:
```bash
# 1. Vérifier la configuration SMTP
grep MAILER_DSN .env

# 2. Tester l'envoi manuel
php bin/console app:check-key-loans

# 3. Vérifier les logs Symfony
tail -f var/log/prod.log
```

---

## 📧 Notifications

### Configuration Email
```bash
# .env
MAILTO=admin@twv.com                         # Pour les erreurs CRON
KEY_LOAN_ALERT_EMAIL=security@twv.com        # Alertes clefs
TASK_ALERT_TO=operations@twv.com             # Alertes tâches
```

### Désactiver les Notifications CRON
```bash
# Ajouter au début du crontab
MAILTO=""
```

---

## 📝 Maintenance

### Désactiver Temporairement une Tâche
```bash
# Commenter la ligne avec #
# */15 * * * * cd $PROJECT_DIR && php bin/console app:check-key-loans
```

### Modifier la Fréquence
```bash
# Passer de 15 à 30 minutes
*/30 * * * * cd $PROJECT_DIR && php bin/console app:check-key-loans
```

### Supprimer Toutes les Tâches
```bash
# Linux
crontab -r

# Windows
Get-ScheduledTask -TaskPath "\TWV Platform\*" | Unregister-ScheduledTask -Confirm:$false
```

---

## 🔗 Fichiers Associés

- **[crontab](../crontab)** - Configuration CRON Linux/macOS
- **[create-windows-tasks.ps1](../create-windows-tasks.ps1)** - Script PowerShell Windows
- **[scheduled-tasks-windows.xml](../scheduled-tasks-windows.xml)** - Exemple XML Windows
- **[docs/CRON-SETUP.md](./CRON-SETUP.md)** - Guide détaillé de configuration

---

**Dernière mise à jour**: 2026-01-07
**Version**: 2.0.0
**Auteur**: TWV Development Team
