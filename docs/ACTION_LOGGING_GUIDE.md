# Guide d'utilisation du système de logging des actions

## Vue d'ensemble

Le système de logging des actions permet de tracer toutes les actions effectuées par les utilisateurs dans l'application.

## Types d'actions disponibles

- **login** : Connexion au système (automatique)
- **logout** : Déconnexion du système (automatique)
- **create** : Création d'une entité
- **update** : Modification d'une entité
- **delete** : Suppression d'une entité
- **view** : Consultation d'une ressource
- **export** : Export de données
- **import** : Import de données
- **download** : Téléchargement de fichier
- **upload** : Upload de fichier

## Utilisation dans vos contrôleurs

### 1. Injecter le service

```php
use App\Service\ActionLoggerService;

class YourController extends AbstractController
{
    public function __construct(
        private ActionLoggerService $actionLogger
    ) {
    }
}
```

### 2. Logger une action

#### Méthode générique

```php
$this->actionLogger->log(
    ActionLoggerService::ACTION_CREATE,
    'Description de l\'action',
    'EntityType',  // Optionnel: type d'entité
    123,          // Optionnel: ID de l'entité
    'Détails supplémentaires'  // Optionnel
);
```

#### Méthodes spécifiques

```php
// Création
$this->actionLogger->logCreate('IncidentReport', $report->getId(), 'Nouveau rapport créé');

// Modification
$this->actionLogger->logUpdate(
    'User',
    $user->getId(),
    'Modification du profil utilisateur',
    'Email changé de old@example.com à new@example.com'
);

// Suppression
$this->actionLogger->logDelete('Task', $task->getId(), 'Tâche supprimée');

// Action personnalisée
$this->actionLogger->log(
    ActionLoggerService::ACTION_EXPORT,
    'Export de la liste des utilisateurs au format CSV'
);
```

## Exemples concrets

### Exemple 1: Logger la création d'un rapport d'incident

```php
#[Route('/incident/new', name: 'incident_new', methods: ['POST'])]
public function create(Request $request): Response
{
    $report = new IncidentReport();
    // ... traitement du formulaire

    $em->persist($report);
    $em->flush();

    // Logger l'action
    $this->actionLogger->logCreate(
        'IncidentReport',
        $report->getId(),
        "Création d'un rapport d'incident"
    );

    return $this->redirectToRoute('incident_index');
}
```

### Exemple 2: Logger une modification avec détails

```php
#[Route('/user/{id}/edit', name: 'user_edit', methods: ['POST'])]
public function edit(User $user, Request $request): Response
{
    $oldEmail = $user->getEmail();

    // ... traitement du formulaire
    $newEmail = $user->getEmail();

    $em->flush();

    // Logger avec détails des modifications
    if ($oldEmail !== $newEmail) {
        $this->actionLogger->logUpdate(
            'User',
            $user->getId(),
            "Modification de l'email utilisateur",
            "Ancien: {$oldEmail}, Nouveau: {$newEmail}"
        );
    }

    return $this->redirectToRoute('user_show', ['id' => $user->getId()]);
}
```

### Exemple 3: Logger un export

```php
#[Route('/reports/export', name: 'reports_export')]
public function export(IncidentReportRepository $repo): Response
{
    $reports = $repo->findAll();

    // ... génération du CSV

    $this->actionLogger->log(
        ActionLoggerService::ACTION_EXPORT,
        "Export de {count(\$reports)} rapports au format CSV"
    );

    return new Response($csv, 200, [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename="reports.csv"'
    ]);
}
```

## Consultation des logs

Les logs sont accessibles via l'interface admin :
- URL: `/admin/logs`
- Menu: Dashboard Admin > Logs Site

### Filtres disponibles

- Type d'action (login, create, update, delete, etc.)
- Type d'utilisateur (admin, utilisateur normal)
- Utilisateur spécifique

### Légende des couleurs

**Types d'actions:**
- Vert : Connexion/Déconnexion
- Bleu : Création
- Jaune : Modification
- Rouge : Suppression
- Violet : Consultation
- Cyan : Export/Téléchargement
- Orange : Upload/Import

**Types d'utilisateurs:**
- Rouge : Administrateur
- Bleu : Utilisateur

## Nettoyage automatique

Pour supprimer les logs de plus de X jours:

```bash
# Via l'interface admin
POST /admin/logs/clear-old
days=90  # Minimum 30 jours
```

## Notes importantes

1. Les logs de connexion/déconnexion sont automatiques
2. Chaque log enregistre: utilisateur, IP, user agent, timestamp
3. Les logs sont liés à l'utilisateur (suppression en cascade)
4. Index sur created_at, user_id et action_type pour les performances
