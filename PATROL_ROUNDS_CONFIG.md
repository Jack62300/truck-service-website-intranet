# Configuration des Rondes de Contrôle

## Variables d'environnement requises

### APP_BASE_URL
URL de base de l'application pour la génération des QR codes de validation.

**Développement local:**
```
APP_BASE_URL=http://127.0.0.1:8888
```

**Production (Scalingo):**
```
APP_BASE_URL=https://twvwebsite.osc-fr1.scalingo.io
```

Cette variable est utilisée pour générer les URLs complètes dans les QR codes des checkpoints.
Format du QR code: `{APP_BASE_URL}/api/patrol/checkpoint/validate/{token}`

### QR_CODE_SECRET_KEY
Clé secrète pour signer les tokens HMAC-SHA256 des QR codes.

**Générer une nouvelle clé:**
```bash
php -r "echo bin2hex(random_bytes(32));"
```

## Configuration sur Scalingo

Pour configurer les variables d'environnement en production:

```bash
scalingo --app twvwebsite env-set APP_BASE_URL=https://twvwebsite.osc-fr1.scalingo.io
```

Vérifier la configuration:
```bash
scalingo --app twvwebsite env
```
