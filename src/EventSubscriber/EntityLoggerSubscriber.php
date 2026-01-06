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
            if (in_array($field, ['updatedAt', 'updated_at', 'modifiedAt'])) {
                continue; // Ignorer les champs de timestamp automatiques
            }

            $oldValue = $this->formatValue($values[0]);
            $newValue = $this->formatValue($values[1]);

            if ($oldValue !== $newValue) {
                $changes[] = "{$field}: {$oldValue} → {$newValue}";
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
            'create' => 'Création',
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
            'IncidentReport' => "d'un rapport d'incident",
            'MainLog' => 'de la main courante',
            'MainLogEntry' => "d'une entrée main courante",
            'EntryLog' => "d'une entrée/sortie véhicule",
            'KeyLoan' => "d'un emprunt de clé",
            'Key' => "d'une clé",
            'User' => "d'un utilisateur",
            'Task' => "d'une tâche",
            'TaskTemplate' => "d'un template de tâche",
            'ControleVehicule' => "d'un contrôle véhicule",
            'PhoneNumber' => "d'un numéro de téléphone",
            'Category' => "d'une catégorie",
            'Fonction' => "d'une fonction",
            'EntryType' => "d'un type d'entrée",
            'EntryMotif' => "d'un motif",
            'ParkingSpot' => "d'une place de parking",
            'PanicAlert' => "d'une alerte panic",
            'PassageConsigne' => "d'un passage de consigne",
            default => "de {$entityName}",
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
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d/m/Y H:i');
        }

        if (is_object($value)) {
            if (method_exists($value, '__toString')) {
                return (string) $value;
            }
            return get_class($value);
        }

        if (is_array($value)) {
            return 'Array[' . count($value) . ']';
        }

        $stringValue = (string) $value;

        // Limiter la longueur
        if (mb_strlen($stringValue) > 50) {
            return mb_substr($stringValue, 0, 47) . '...';
        }

        return $stringValue;
    }
}
