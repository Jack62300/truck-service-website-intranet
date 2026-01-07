<?php

namespace App\EventSubscriber;

use App\Entity\ActionLog;
use App\Entity\User;
use App\Repository\ActionLogRepository;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

class EntityLoggerSubscriber implements EventSubscriber
{
    private array $entitiesToLog = [];

    public function __construct(
        private ActionLogRepository $actionLogRepository,
        private Security $security,
        private RequestStack $requestStack
    ) {
    }

    public function getSubscribedEvents(): array
    {
        return [
            Events::postPersist,
            Events::postUpdate,
            Events::postRemove,
        ];
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        $entity = $args->getObject();

        // Ne pas logger les ActionLog eux-mêmes pour éviter la boucle infinie
        if ($entity instanceof ActionLog) {
            return;
        }

        $this->logAction('create', $entity);
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof ActionLog) {
            return;
        }

        $changeSet = $args->getObjectManager()
            ->getUnitOfWork()
            ->getEntityChangeSet($entity);

        // Créer un résumé des modifications
        $changes = [];
        foreach ($changeSet as $field => $values) {
            if (in_array($field, ['updatedAt', 'updated_at', 'modifiedAt', 'createdAt', 'created_at'])) {
                continue; // Ignorer les champs de timestamp automatiques
            }

            $oldValue = $this->formatValue($values[0]);
            $newValue = $this->formatValue($values[1]);

            if ($oldValue !== $newValue) {
                $fieldLabel = $this->translateFieldName($field);
                $changes[] = "{$fieldLabel}: {$oldValue} → {$newValue}";
            }
        }

        $details = !empty($changes) ? implode(', ', $changes) : null;
        $this->logAction('update', $entity, $details);
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof ActionLog) {
            return;
        }

        $this->logAction('delete', $entity);
    }

    private function logAction(string $actionType, object $entity, ?string $details = null): void
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return; // Ne log pas si pas d'utilisateur connecté
        }

        $request = $this->requestStack->getCurrentRequest();

        // Obtenir le nom de l'entité
        $entityClass = get_class($entity);
        $entityName = $this->getEntityShortName($entityClass);

        // Obtenir l'ID de l'entité
        $entityId = $this->getEntityId($entity);

        // Créer une description lisible
        $description = $this->generateDescription($actionType, $entityName, $entity);

        $log = new ActionLog();
        $log->setUser($user);
        $log->setActionType($actionType);
        $log->setDescription($description);
        $log->setEntityType($entityName);
        $log->setEntityId($entityId);
        $log->setDetails($details);
        $log->setIpAddress($request?->getClientIp() ?? '0.0.0.0');
        $log->setUserAgent($request?->headers->get('User-Agent'));
        $log->setIsAdmin(in_array('ROLE_ADMIN', $user->getRoles(), true));

        $this->actionLogRepository->save($log, true);
    }

    private function getEntityShortName(string $fullClassName): string
    {
        $parts = explode('\\', $fullClassName);
        return end($parts);
    }

    private function getEntityId(object $entity): ?int
    {
        if (method_exists($entity, 'getId')) {
            return $entity->getId();
        }

        return null;
    }

    private function generateDescription(string $actionType, string $entityName, object $entity): string
    {
        $action = match($actionType) {
            'create' => 'Ajout',
            'update' => 'Modification',
            'delete' => 'Suppression',
            default => 'Action',
        };

        // Traduire les noms d'entités courants
        $entityLabel = $this->translateEntityName($entityName);

        // Essayer d'obtenir un identifiant lisible de l'entité
        $identifier = $this->getEntityIdentifier($entity);

        if ($identifier) {
            return "{$action} {$entityLabel} : {$identifier}";
        }

        return "{$action} {$entityLabel}";
    }

    private function translateEntityName(string $entityName): string
    {
        return match($entityName) {
            'IncidentReport' => "d'un incident",
            'MainLog' => 'de la main courante',
            'MainLogEntry' => "dans la main courante",
            'EntryLog' => "d'une entrée/sortie de véhicule",
            'KeyLoan' => "d'un emprunt de clé",
            'Key' => "d'une clé",
            'User' => "d'un agent",
            'Task' => "d'une tâche",
            'TaskTemplate' => "d'un modèle de tâche",
            'ControleVehicule' => "d'un contrôle de véhicule",
            'PhoneNumber' => "d'un numéro de téléphone",
            'Category' => "d'une catégorie",
            'Fonction' => "d'un poste",
            'EntryType' => "d'un type d'entrée",
            'EntryMotif' => "d'un motif d'entrée",
            'ParkingSpot' => "d'une place de parking",
            'ParkingCounter' => "du compteur de parking",
            'PanicAlert' => "d'une alerte d'urgence",
            'PassageConsigne' => "d'une transmission de consigne",

            // Cash register entities
            'CashRegister' => "d'une caisse enregistreuse",
            'CashClosure' => "d'une clôture de caisse",
            'CashInitialization' => "d'une initialisation de caisse",
            'AccountingEntry' => "d'une écriture comptable",
            'MonthlyAccountingClosure' => "d'une clôture comptable mensuelle",

            default => "de {$entityName}",
        };
    }

    private function translateFieldName(string $fieldName): string
    {
        return match($fieldName) {
            // Champs communs
            'title' => 'Titre',
            'name' => 'Nom',
            'description' => 'Description',
            'status' => 'Statut',
            'label' => 'Libellé',
            'value' => 'Valeur',
            'email' => 'Email',
            'phone' => 'Téléphone',
            'address' => 'Adresse',
            'isActive' => 'Actif',
            'isCompleted' => 'Terminé',
            'isClosed' => 'Clôturé',

            // Utilisateurs
            'prenom' => 'Prénom',
            'nom' => 'Nom',
            'username' => "Nom d'utilisateur",
            'password' => 'Mot de passe',
            'roles' => 'Rôles',
            'fonction' => 'Poste',
            'avatarName' => 'Avatar',
            'isConnected' => 'Connecté',

            // Dates
            'date' => 'Date',
            'startDate' => 'Date de début',
            'endDate' => 'Date de fin',
            'dueDate' => "Date d'échéance",
            'completedAt' => 'Terminé le',
            'closedAt' => 'Clôturé le',

            // Véhicules et parking
            'vehicleRegistration' => 'Immatriculation',
            'vehicleType' => 'Type de véhicule',
            'driverName' => 'Nom du conducteur',
            'entryTime' => "Heure d'entrée",
            'exitTime' => 'Heure de sortie',
            'spotNumber' => 'Numéro de place',
            'isOccupied' => 'Occupé',

            // Clés
            'keyNumber' => 'Numéro de clé',
            'location' => 'Emplacement',
            'borrowedBy' => 'Emprunté par',
            'returnedAt' => 'Rendu le',

            // Tâches
            'priority' => 'Priorité',
            'assignedTo' => 'Assigné à',
            'category' => 'Catégorie',

            // Incidents
            'severity' => 'Gravité',
            'reportedBy' => 'Signalé par',
            'resolvedAt' => 'Résolu le',

            // Cash register fields
            'totalCash' => 'Total espèces',
            'totalBook' => 'Total cahier',
            'difference' => 'Écart',
            'coins001' => 'Pièces 0,01€',
            'coins002' => 'Pièces 0,02€',
            'coins005' => 'Pièces 0,05€',
            'coins010' => 'Pièces 0,10€',
            'coins020' => 'Pièces 0,20€',
            'coins050' => 'Pièces 0,50€',
            'coins100' => 'Pièces 1€',
            'coins200' => 'Pièces 2€',
            'bills005' => 'Billets 5€',
            'bills010' => 'Billets 10€',
            'bills020' => 'Billets 20€',
            'bills050' => 'Billets 50€',
            'bills100' => 'Billets 100€',
            'bills200' => 'Billets 200€',
            'bills500' => 'Billets 500€',
            'entryNumber' => 'Numéro d\'écriture',
            'entryDate' => 'Date d\'écriture',
            'amount' => 'Montant',
            'type' => 'Type',
            'paymentMethod' => 'Moyen de paiement',
            'bookAmount' => 'Montant cahier',
            'initDate' => 'Date d\'initialisation',
            'closureDate' => 'Date de clôture',
            'closedBy' => 'Clôturé par',
            'totalRecettes' => 'Total recettes',
            'totalDepenses' => 'Total dépenses',
            'entriesCount' => 'Nombre d\'écritures',
            'pdfPath' => 'Chemin PDF',
            'balance' => 'Solde',
            'entryCount' => 'Nombre d\'écritures',
            'cancelledEntryCount' => 'Écritures annulées',
            'periodStart' => 'Début de période',
            'periodEnd' => 'Fin de période',
            'isClosed' => 'Clôturé',
            'createdBy' => 'Créé par',
            'cancelledAt' => 'Annulé le',
            'cancelledBy' => 'Annulé par',
            'cancelReason' => 'Raison d\'annulation',

            default => ucfirst($fieldName),
        };
    }

    private function getEntityIdentifier(object $entity): ?string
    {
        // Essayer différentes méthodes pour obtenir un identifiant lisible
        $methods = ['getTitle', 'getName', 'getLabel', 'getDescription', 'getEmail', 'getPrenom'];

        foreach ($methods as $method) {
            if (method_exists($entity, $method)) {
                $value = $entity->$method();
                if ($value && is_string($value)) {
                    return mb_substr($value, 0, 50); // Limiter à 50 caractères
                }
            }
        }

        // Pour les utilisateurs, construire "Prénom Nom"
        if (method_exists($entity, 'getPrenom') && method_exists($entity, 'getNom')) {
            return $entity->getPrenom() . ' ' . $entity->getNom();
        }

        // Dernier recours : utiliser l'ID
        if (method_exists($entity, 'getId') && $entity->getId()) {
            return '#' . $entity->getId();
        }

        return null;
    }

    private function formatValue($value): string
    {
        if ($value === null) {
            return 'vide';
        }

        if (is_bool($value)) {
            return $value ? 'Oui' : 'Non';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y à H:i');
        }

        if (is_object($value)) {
            if (method_exists($value, '__toString')) {
                return (string) $value;
            }
            // Ne pas afficher le nom de la classe technique
            return 'modifié';
        }

        if (is_array($value)) {
            return count($value) . ' éléments';
        }

        $stringValue = (string) $value;

        // Limiter la longueur
        if (mb_strlen($stringValue) > 50) {
            return mb_substr($stringValue, 0, 47) . '...';
        }

        return $stringValue;
    }
}
