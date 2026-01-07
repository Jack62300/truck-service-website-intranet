# Configuration des Tâches CRON - TWV Platform

## 🔑 Alerte Prêt de Clefs

### Description
Vérifie toutes les 15 minutes les prêts de clefs actifs (non retournés) et envoie un email d'alerte si le prêt dépasse 1 heure.

### Commande Symfony
```bash
php bin/console app:check-key-loans
```

### Configuration CRON (Production)

#### Sur Scalingo
Scalingo ne supporte pas directement les cron jobs. Utilisez plutôt **Scalingo Scheduler** ou un service externe comme **cron-job.org** ou **EasyCron**.

**Option 1: Scalingo Scheduler (Recommandé)**
```bash
# Via Scalingo CLI
scalingo --app twvwebsite cron-tasks add "*/15 * * * * php bin/console app:check-key-loans"
```

**Option 2: Service Externe (cron-job.org)**
1. Créer un compte sur https://cron-job.org
2. Ajouter une tâche:
   - **URL**: `https://twvwebsite.osc-fr1.scalingo.io/api/cron/check-key-loans` (à créer)
   - **Interval**: Toutes les 15 minutes
   - **Method**: POST avec authentification

**Option 3: GitHub Actions (Alternative)**
Créer `.github/workflows/check-key-loans.yml`:
```yaml
name: Check Key Loans
on:
  schedule:
    - cron: '*/15 * * * *'  # Toutes les 15 minutes
  workflow_dispatch:  # Permet exécution manuelle

jobs:
  check:
    runs-on: ubuntu-latest
    steps:
      - name: Trigger key loan check
        run: |
          curl -X POST https://twvwebsite.osc-fr1.scalingo.io/api/cron/check-key-loans \
            -H "Authorization: Bearer ${{ secrets.CRON_TOKEN }}"
```

#### Sur Serveur Linux Classique
```bash
# Éditer le crontab
crontab -e

# Ajouter la ligne suivante
*/15 * * * * cd /chemin/vers/twvwebsite && php bin/console app:check-key-loans >> /var/log/twv-key-loans.log 2>&1
```

#### Sur Windows (Planificateur de Tâches)
1. Ouvrir le Planificateur de tâches Windows
2. Créer une tâche de base:
   - **Nom**: TWV - Check Key Loans
   - **Déclencheur**: Quotidien, répéter toutes les 15 minutes pendant 24 heures
   - **Action**: Démarrer un programme
   - **Programme**: `C:\wamp64\bin\php\php8.3.6\php.exe`
   - **Arguments**: `bin/console app:check-key-loans`
   - **Dossier de démarrage**: `C:\twvwebsite`

### Test Manuel

#### En développement
```bash
# Depuis la racine du projet
php bin/console app:check-key-loans

# Avec mode verbose
php bin/console app:check-key-loans -v
```

#### Vérifier les logs
```bash
# Sur Scalingo
scalingo --app twvwebsite logs --lines 100 | grep "check-key-loans"

# Sur serveur Linux
tail -f /var/log/twv-key-loans.log
```

### Configuration Email

#### Variables d'environnement (.env)
```bash
# SMTP Configuration
SMTP_HOST=mail.securitydashboard.fr
SMTP_PORT=587
SMTP_USER=contact@securitydashboard.fr
SMTP_PASS=VotreMot

DePasse
MAILER_DSN=smtp://%env(urlencode:SMTP_USER)%:%env(urlencode:SMTP_PASS)%@%env(SMTP_HOST)%:%env(SMTP_PORT)%?encryption=tls
MAILER_FROM=contact@securitydashboard.fr
MAILER_FROM_NAME="TWV Planning"

# Email de destination pour les alertes
KEY_LOAN_ALERT_EMAIL=contact@securitydashboard.fr
```

#### Configuration SMTP Alternatives

**Port 465 (SSL - Plus sécurisé mais parfois bloqué)**
```bash
SMTP_PORT=465
MAILER_DSN=smtp://%env(urlencode:SMTP_USER)%:%env(urlencode:SMTP_PASS)%@%env(SMTP_HOST)%:465?encryption=ssl
```

**Port 587 (TLS - Recommandé pour compatibilité)**
```bash
SMTP_PORT=587
MAILER_DSN=smtp://%env(urlencode:SMTP_USER)%:%env(urlencode:SMTP_PASS)%@%env(SMTP_HOST)%:587?encryption=tls
```

**Port 25 (Non chiffré - NON RECOMMANDÉ)**
```bash
SMTP_PORT=25
MAILER_DSN=smtp://%env(urlencode:SMTP_USER)%:%env(urlencode:SMTP_PASS)%@%env(SMTP_HOST)%:25
```

### Fonctionnement

1. **Détection**: La commande recherche tous les prêts avec:
   - `returnedAt = null` (non retournés)
   - `alertSent = false` (alerte pas encore envoyée)

2. **Calcul du temps**: Pour chaque prêt, calcule le temps écoulé depuis `loanedAt`

3. **Seuil d'alerte**: Si `temps écoulé >= 1 heure`, envoie un email

4. **Marquage**: Après envoi, met `alertSent = true` pour éviter les doublons

5. **Email**: Envoyé à `KEY_LOAN_ALERT_EMAIL` avec:
   - Informations complètes du prêt
   - Temps écoulé formaté (ex: 2h15)
   - Détails de l'emprunteur et de la clef

### Format de l'Email

#### Objet
```
🔑 Alerte Prêt de Clef - Clef #123 - 2h15 écoulé
```

#### Contenu HTML
- En-tête stylisé avec gradient
- Tableau récapitulatif du prêt
- Badge de durée écoulée
- Recommandation d'action

#### Contenu Texte Brut
- Version plain text pour les clients email ne supportant pas HTML
- Formatage ASCII lisible

### Surveillance

#### Vérifier l'exécution
```bash
# Logs de la dernière exécution
php bin/console app:check-key-loans

# Résultat attendu:
# 🔑 Vérification des prêts de clefs
# Email d'alerte: contact@securitydashboard.fr
# 📋 2 prêt(s) de clef actif(s) trouvé(s)
# ⚠️  Clef #A123 (Portail Nord) - Prêtée depuis 2.5 heures à Jean Dupont
# ✉️  Email envoyé pour la clef #A123
# ✅ 1 alerte(s) envoyée(s) avec succès
```

#### Métriques à surveiller
- **Taux d'échec d'envoi**: `grep "❌ Erreur" /var/log/twv-key-loans.log`
- **Nombre d'alertes**: `grep "✅.*alerte" /var/log/twv-key-loans.log`
- **Prêts problématiques**: Ceux qui restent > 24h

### Dépannage

#### Erreur: "Connection refused"
```bash
# Vérifier la connexion SMTP
telnet mail.securitydashboard.fr 587

# Tester avec openssl
openssl s_client -connect mail.securitydashboard.fr:587 -starttls smtp
```

#### Erreur: "Authentication failed"
```bash
# Vérifier les credentials
echo -n 'contact@securitydashboard.fr' | base64
echo -n 'VotreMotDePasse' | base64

# Tester l'authentification manuelle
telnet mail.securitydashboard.fr 587
EHLO localhost
AUTH LOGIN
[entrer les credentials en base64]
```

#### Emails non reçus
1. Vérifier les spams/courrier indésirable
2. Vérifier les logs Symfony: `var/log/dev.log` ou `var/log/prod.log`
3. Vérifier le DSN: `php bin/console debug:config framework mailer`
4. Tester l'envoi manuel:
   ```bash
   php bin/console messenger:consume async -vv
   ```

### Sécurité

#### Bonnes Pratiques
- ✅ Utiliser TLS/SSL (ports 465 ou 587)
- ✅ Ne JAMAIS commiter les mots de passe dans Git
- ✅ Utiliser des variables d'environnement
- ✅ Limiter les destinataires des alertes
- ✅ Logger les tentatives d'envoi

#### Variables Sensibles (.env.local)
```bash
# NE PAS COMMITER CE FICHIER
SMTP_PASS=VotreVraiMotDePasse
KEY_LOAN_ALERT_EMAIL=admin@votredomaine.com
```

### Notifications Alternatives

Si les emails ne fonctionnent pas, considérer:
- **Slack**: Webhook pour notifications instantanées
- **SMS**: Via Twilio ou similar
- **Discord**: Bot webhook
- **Pushover**: Notifications push mobile

---

**Dernière mise à jour**: 2026-01-07
**Version**: 1.0.0
**Auteur**: TWV Development Team
