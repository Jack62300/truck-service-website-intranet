# Système d'Authentification à Deux Facteurs (2FA)

## 📋 Vue d'ensemble

Le système 2FA de TWV Platform est conçu pour garantir une sécurité maximale en rendant l'authentification à deux facteurs **obligatoire et permanente** après la première connexion.

---

## 🔐 Règles de Sécurité

### 1. **Activation Obligatoire à la Première Connexion**

Dès qu'un utilisateur se connecte pour la première fois :
- ✅ Le flag `twoFactorRequired` est automatiquement activé
- ✅ L'utilisateur est **redirigé vers son profil** et ne peut accéder à aucune autre page
- ✅ Il **doit scanner le QR code** avec Google Authenticator
- ✅ Il **doit valider un code** pour activer le 2FA

**Implémentation** : [LoginSubscriber.php:31-37](../src/EventSubscriber/LoginSubscriber.php#L31-L37)

```php
// Après chaque login réussi
if (!$user->isTwoFactorRequired()) {
    $user->setTwoFactorRequired(true);
}
```

**Routes bloquées** : [TwoFactorEnforcementSubscriber.php:54-76](../src/EventSubscriber/TwoFactorEnforcementSubscriber.php#L54-L76)

Seules 4 routes sont accessibles avant activation du 2FA :
- `/profile` (configuration 2FA)
- `/profile/2fa/enable` (activation)
- `/profile/2fa/disable` (désactivation - bloquée si obligatoire)
- `/logout` (déconnexion)

---

### 2. **Impossible à Retirer par l'Utilisateur**

Une fois le 2FA configuré :
- ❌ L'utilisateur **ne peut PAS le désactiver** lui-même
- ✅ Le bouton "Désactiver" est **masqué** dans l'interface
- ✅ Si tentative de désactivation, une **exception est levée**

**Implémentation** : [User.php:220-232](../src/Entity/User.php#L220-L232)

```php
public function disableTwoFactor(): void
{
    // Empêcher la désactivation si obligatoire
    if ($this->twoFactorRequired) {
        throw new \LogicException(
            'La double authentification est obligatoire et ne peut pas être désactivée.'
        );
    }

    // Désactivation uniquement si non obligatoire
    $this->isTwoFactorEnabled = false;
    $this->googleAuthenticatorSecret = null;
}
```

**Interface utilisateur** : [templates/profile/index.html.twig:84-92](../templates/profile/index.html.twig#L84-L92)

```twig
{% if user.isTwoFactorRequired %}
    <div class="alert alert-danger">
        La double authentification est obligatoire et ne peut pas être désactivée.
    </div>
{% else %}
    <form method="post" action="{{ path('app_profile_2fa_disable') }}">
        <button type="submit" class="btn btn-secondary">Désactiver</button>
    </form>
{% endif %}
```

---

### 3. **Réinitialisation par l'Administrateur**

Seul un **administrateur** (ROLE_ADMIN) peut réinitialiser le 2FA d'un utilisateur :
- ✅ Via la page `/admin/users`
- ✅ Bouton "Réinitialiser 2FA" avec **confirmation**
- ✅ L'utilisateur devra **reconfigurer son 2FA** à la prochaine connexion
- ❌ Un admin **ne peut pas** réinitialiser son propre 2FA

**Route** : `POST /admin/users/{id}/reset-2fa`

**Implémentation** : [UserAdminController.php:190-231](../src/Controller/Admin/UserAdminController.php#L190-L231)

```php
#[Route('/{id}/reset-2fa', name: 'admin_users_reset_2fa', methods: ['POST'])]
public function reset2fa(User $user, Request $request, EntityManagerInterface $em): Response
{
    $this->denyAccessUnlessGranted('ROLE_ADMIN');

    // Vérification CSRF
    if (!$this->isCsrfTokenValid('reset_2fa_' . $user->getId(), $request->request->get('_token'))) {
        throw $this->createAccessDeniedException('Token CSRF invalide.');
    }

    // Empêcher de réinitialiser son propre 2FA
    if ($user === $this->getUser()) {
        $this->addFlash('danger', 'Vous ne pouvez pas réinitialiser votre propre double authentification.');
        return $this->redirectToRoute('admin_users_index');
    }

    // Réinitialisation complète
    $user->resetTwoFactor();
    $em->flush();

    $this->addFlash('success', sprintf(
        'Le 2FA de %s %s a été réinitialisé. L\'utilisateur devra le reconfigurer à sa prochaine connexion.',
        $user->getPrenom(),
        $user->getNom()
    ));

    return $this->redirectToRoute('admin_users_index');
}
```

**Méthode de réinitialisation** : [User.php:240-246](../src/Entity/User.php#L240-L246)

```php
public function resetTwoFactor(): void
{
    // Réinitialiser comme si le compte était nouveau
    $this->googleAuthenticatorSecret = null;
    $this->isTwoFactorEnabled = false;
    $this->twoFactorRequired = true; // Force la reconfiguration
}
```

---

## 🎯 Cycle de Vie du 2FA

### Étape 1 : Création du Compte
```
Utilisateur créé
├── twoFactorRequired = false
├── isTwoFactorEnabled = false
└── googleAuthenticatorSecret = null
```

### Étape 2 : Première Connexion
```
Login réussi → LoginSubscriber
├── twoFactorRequired = true (permanent)
└── Redirection vers /profile
```

### Étape 3 : Configuration 2FA
```
Utilisateur sur /profile
├── Génération automatique du secret
├── Affichage du QR Code
└── Validation d'un code 6 chiffres
    └── isTwoFactorEnabled = true
```

### Étape 4 : Connexions Suivantes
```
Login avec email/password
├── Validation réussie
└── Demande du code 2FA (écran 2fa_login)
    ├── Code valide → Accès accordé
    └── Code invalide → Accès refusé
```

### Étape 5 : Réinitialisation par Admin (optionnelle)
```
Admin clique sur "Réinitialiser 2FA"
├── googleAuthenticatorSecret = null
├── isTwoFactorEnabled = false
├── twoFactorRequired = true (reste obligatoire)
└── À la prochaine connexion → Retour à l'Étape 3
```

---

## 🛡️ Sécurité

### Protection CSRF
- ✅ Tous les formulaires 2FA ont des **tokens CSRF**
- ✅ Routes POST protégées : `app_profile_2fa_enable`, `app_profile_2fa_disable`, `admin_users_reset_2fa`

### Validation des Codes
- ✅ Codes 2FA validés via `GoogleAuthenticatorInterface::checkCode()`
- ✅ Codes temporaires (30 secondes de validité)
- ✅ Impossible de réutiliser un code

### Restrictions d'Accès
- ✅ Seul ROLE_ADMIN peut réinitialiser le 2FA
- ✅ Un admin ne peut pas réinitialiser son propre 2FA
- ✅ Routes bloquées tant que le 2FA n'est pas configuré

---

## 📊 Interface Admin

### Liste des Utilisateurs

Nouvelle colonne **"2FA"** dans `/admin/users` :

| Statut 2FA | Badge | Description |
|------------|-------|-------------|
| **Activé** | 🟢 Activé | 2FA configuré et fonctionnel |
| **En attente** | 🟠 En attente | Utilisateur doit configurer son 2FA |
| **Désactivé** | ⚪ Désactivé | Cas rare (ancien compte avant obligation) |

### Actions Disponibles

1. **✏️ Modifier** : Éditer email, nom, rôles, etc.
2. **🔴 Désactiver / 🟢 Réactiver** : Bloquer/débloquer le compte
3. **🔄 Réinitialiser 2FA** : Forcer une reconfiguration (apparaît uniquement si 2FA actif/en attente)

---

## 🧪 Tests

### Tests Manuels

1. **Créer un utilisateur** via `/admin/users/new`
2. **Se connecter** avec ce compte
3. **Vérifier la redirection** vers `/profile`
4. **Scanner le QR code** avec Google Authenticator
5. **Activer le 2FA** avec un code valide
6. **Vérifier** que le bouton "Désactiver" est masqué
7. **Se déconnecter** et **se reconnecter**
8. **Vérifier** que le code 2FA est demandé
9. **Se connecter en admin** et **réinitialiser le 2FA** de l'utilisateur
10. **Se reconnecter** avec l'utilisateur et **vérifier** qu'il doit reconfigurer

---

## 📝 Fichiers Concernés

### Entité
- **[src/Entity/User.php](../src/Entity/User.php)**
  - `disableTwoFactor()` : Désactivation avec vérification
  - `resetTwoFactor()` : Réinitialisation admin

### Contrôleurs
- **[src/Controller/ProfileController.php](../src/Controller/ProfileController.php)**
  - `index()` : Affichage du QR code
  - `enable2fa()` : Activation du 2FA
  - `disable2fa()` : Désactivation (bloquée si obligatoire)

- **[src/Controller/Admin/UserAdminController.php](../src/Controller/Admin/UserAdminController.php)**
  - `reset2fa()` : Réinitialisation admin

### Event Subscribers
- **[src/EventSubscriber/LoginSubscriber.php](../src/EventSubscriber/LoginSubscriber.php)**
  - Active `twoFactorRequired` après chaque login

- **[src/EventSubscriber/TwoFactorEnforcementSubscriber.php](../src/EventSubscriber/TwoFactorEnforcementSubscriber.php)**
  - Bloque l'accès si 2FA non configuré

### Templates
- **[templates/profile/index.html.twig](../templates/profile/index.html.twig)**
  - Configuration 2FA utilisateur

- **[templates/admin/users/index.html.twig](../templates/admin/users/index.html.twig)**
  - Gestion admin avec bouton de réinitialisation

---

## ✅ Conformité

| Exigence | Statut | Implémentation |
|----------|--------|----------------|
| 1ère connexion : 2FA obligatoire | ✅ **OK** | LoginSubscriber + TwoFactorEnforcementSubscriber |
| Impossible à retirer par l'utilisateur | ✅ **OK** | User::disableTwoFactor() + UI masquée |
| Admin peut réinitialiser | ✅ **OK** | UserAdminController::reset2fa() |
| Protection CSRF | ✅ **OK** | Tokens sur tous les formulaires |
| Validation sécurisée | ✅ **OK** | GoogleAuthenticatorInterface |

---

## 🚀 Déploiement

Aucune migration nécessaire. Les champs sont déjà présents dans la base de données :
- `is_two_factor_enabled` (boolean)
- `two_factor_required` (boolean)
- `google_authenticator_secret` (string, nullable)

---

**Dernière mise à jour** : 2026-01-07
**Version** : 1.0.0
**Auteur** : TWV Development Team
