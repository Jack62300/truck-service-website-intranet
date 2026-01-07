# Tests TWV Platform

Ce dossier contient l'ensemble des tests unitaires, d'intégration et fonctionnels pour l'application TWV.

## Structure des tests

```
tests/
├── Entity/                    # Tests unitaires des entités
│   ├── ConsumableTest.php    # Tests de l'entité Consumable
│   └── UserTest.php           # Tests de l'entité User
├── Repository/                # Tests des repositories
│   └── ConsumableRepositoryTest.php
├── Controller/                # Tests d'intégration des contrôleurs
│   ├── SecurityControllerTest.php
│   ├── ConsumableControllerTest.php
│   └── AdminDashboardControllerTest.php
├── Functional/                # Tests fonctionnels end-to-end
│   ├── NavigationTest.php
│   └── ConsumableWorkflowTest.php
└── Security/                  # Tests de sécurité
    ├── RoleHierarchyTest.php
    └── AccessControlTest.php
```

## Lancer les tests

### Tous les tests
```bash
php bin/phpunit
```

### Tests par catégorie
```bash
# Tests unitaires
php bin/phpunit --testsuite Unit

# Tests d'intégration
php bin/phpunit --testsuite Integration

# Tests fonctionnels
php bin/phpunit --testsuite Functional

# Tests de sécurité
php bin/phpunit --testsuite Security
```

### Tests spécifiques
```bash
# Un seul fichier
php bin/phpunit tests/Entity/ConsumableTest.php

# Une seule méthode
php bin/phpunit --filter testConsumableCreation
```

### Avec couverture de code
```bash
php bin/phpunit --coverage-html coverage/
```

## Types de tests

### 1. Tests Unitaires (Entity/)
- Test des méthodes des entités
- Test de la logique métier
- Test des validations
- Pas de dépendances externes

### 2. Tests de Repository (Repository/)
- Test des requêtes personnalisées
- Test de la persistance
- Utilise la base de données de test

### 3. Tests de Contrôleurs (Controller/)
- Test des routes et autorisations
- Test des formulaires
- Test des redirections
- Test des réponses HTTP

### 4. Tests Fonctionnels (Functional/)
- Test des workflows complets
- Test de la navigation
- Test des interactions utilisateur
- Simule un utilisateur réel

### 5. Tests de Sécurité (Security/)
- Test des rôles et permissions
- Test CSRF
- Test XSS
- Test injection SQL
- Test des contrôles d'accès

## Ce qui est testé

### Entités
✅ Création et propriétés
✅ Méthodes de calcul (stock %, stock bas)
✅ Timestamps
✅ Validations

### Sécurité
✅ Authentification requise
✅ Hiérarchie des rôles
✅ Contrôles d'accès par rôle
✅ Protection CSRF
✅ Protection XSS
✅ Protection injection SQL

### Fonctionnalités
✅ Gestion des consommables (CRUD)
✅ Utilisation/Réapprovisionnement
✅ Export PDF
✅ Alertes stock bas
✅ Dashboard admin
✅ Navigation et menus

### Workflows
✅ Création d'un consommable
✅ Utilisation d'un consommable
✅ Génération de PDF
✅ Affichage des alertes
✅ Navigation complète

## Configuration

La configuration des tests se trouve dans `phpunit.xml.dist`.

Variables d'environnement pour les tests:
- `APP_ENV=test`
- `DATABASE_URL` configurée dans `.env.test`

## Base de données de test

Les tests utilisent une base de données séparée configurée dans `.env.test`.

Pour préparer la base de test:
```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:schema:create --env=test
php bin/console doctrine:fixtures:load --env=test
```

## Bonnes pratiques

1. **Isolation**: Chaque test doit être indépendant
2. **Cleanup**: Nettoyer les données créées dans tearDown()
3. **Nommage**: Noms de tests descriptifs (testUserCanCreateConsumable)
4. **AAA Pattern**: Arrange, Act, Assert
5. **Data Providers**: Utiliser pour tester plusieurs cas
6. **Mocks**: Mocker les dépendances externes

## Ajout de nouveaux tests

Pour ajouter un nouveau test:

1. Créer le fichier dans le bon dossier
2. Hériter de `TestCase` (unitaire) ou `WebTestCase` (fonctionnel)
3. Utiliser les annotations PHPUnit
4. Suivre la convention de nommage `test*`
5. Documenter les cas de test complexes

## CI/CD

Les tests sont automatiquement exécutés:
- Sur chaque push
- Avant chaque merge
- Dans le pipeline de déploiement

Tous les tests doivent passer avant le déploiement en production.
