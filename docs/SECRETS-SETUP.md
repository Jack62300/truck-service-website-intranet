# Configuration des Secrets Symfony

## Pourquoi utiliser les secrets ?

Les credentials sensibles (mots de passe SMTP, APP_SECRET, clés API) ne doivent **jamais** être committés dans le dépôt Git. Symfony propose un système de secrets chiffrés pour gérer ces valeurs de manière sécurisée.

## Configuration initiale (une seule fois)

### 1. Générer les clés de chiffrement

```bash
# Générer les clés pour l'environnement prod
php bin/console secrets:generate-keys --env=prod

# Cela crée :
# - config/secrets/prod/prod.encrypt.public.php (peut être committé)
# - config/secrets/prod/prod.decrypt.private.php (NE PAS COMMITTER)
```

### 2. Ajouter la clé privée au .gitignore

```bash
echo "config/secrets/prod/prod.decrypt.private.php" >> .gitignore
```

### 3. Définir les secrets

```bash
# APP_SECRET (générer une chaîne aléatoire de 32+ caractères)
php bin/console secrets:set APP_SECRET --env=prod

# SMTP Password
php bin/console secrets:set SMTP_PASS --env=prod

# Mercure JWT Secret
php bin/console secrets:set MERCURE_JWT_SECRET --env=prod

# QR Code Secret Key
php bin/console secrets:set QR_CODE_SECRET_KEY --env=prod
```

### 4. Vérifier les secrets configurés

```bash
php bin/console secrets:list --reveal --env=prod
```

## Déploiement

### Option A : Copier la clé privée sur le serveur

```bash
# Sur votre machine locale
scp config/secrets/prod/prod.decrypt.private.php user@server:/path/to/project/config/secrets/prod/
```

### Option B : Variable d'environnement (recommandé pour CI/CD)

```bash
# Encoder la clé privée en base64
base64 config/secrets/prod/prod.decrypt.private.php

# Sur le serveur, définir la variable :
export SYMFONY_DECRYPTION_SECRET="contenu_base64_ici"
```

## Liste des secrets à configurer

| Secret | Description | Exemple |
|--------|-------------|---------|
| `APP_SECRET` | Clé secrète Symfony (CSRF, cookies) | Chaîne aléatoire 32+ chars |
| `SMTP_PASS` | Mot de passe SMTP | Votre mot de passe email |
| `MERCURE_JWT_SECRET` | Secret JWT pour Mercure | Chaîne aléatoire 32+ chars |
| `QR_CODE_SECRET_KEY` | Clé pour signer les QR codes | Chaîne aléatoire 64+ chars |
| `DATABASE_PASSWORD` | (optionnel) Mot de passe BDD | Votre mot de passe MySQL |

## Rotation des secrets

Pour changer un secret :

```bash
# Mettre à jour le secret
php bin/console secrets:set SMTP_PASS --env=prod

# Vérifier
php bin/console secrets:list --reveal --env=prod

# Déployer
git add config/secrets/prod/*.php
git commit -m "Rotate SMTP secret"
git push prod master
```

## En cas de compromission

Si la clé privée est compromise :

```bash
# 1. Générer de nouvelles clés
php bin/console secrets:generate-keys --env=prod --rotate

# 2. Re-définir tous les secrets
php bin/console secrets:set APP_SECRET --env=prod
php bin/console secrets:set SMTP_PASS --env=prod
# etc.

# 3. Déployer immédiatement
```

## Référence

- [Documentation Symfony Secrets](https://symfony.com/doc/current/configuration/secrets.html)
