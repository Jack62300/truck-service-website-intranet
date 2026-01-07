<?php

namespace App\Service;

use App\Entity\InternalAlert;
use App\Entity\KeyLoan;
use App\Entity\User;
use App\Repository\InternalAlertRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service centralisant la création d'alertes internes
 * Remplace progressivement l'envoi d'emails par des notifications internes
 */
class AlertNotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalAlertRepository $alertRepo
    ) {}

    // ========================================
    // ALERTES PRÊT DE CLEFS
    // ========================================

    /**
     * Crée une alerte pour un prêt de clef dépassant 1 heure
     */
    public function createKeyLoanAlert(KeyLoan $loan, float $hoursDiff): InternalAlert
    {
        $key = $loan->getKeyEntity();
        $agent = $loan->getAgent();
        $borrower = $loan->getBorrowerName();
        $plateOrService = $loan->getPlateOrService();

        // Calcul du temps formaté
        $hours = floor($hoursDiff);
        $minutes = round(($hoursDiff - $hours) * 60);
        $durationText = sprintf('%dh%02d', $hours, $minutes);

        $alert = new InternalAlert();
        $alert->setType('key_loan');
        $alert->setPriority($hoursDiff >= 3 ? 'critical' : 'high');
        $alert->setTitle(sprintf('Prêt de clef #%s dépassé - %s', $key->getNumber(), $durationText));
        $alert->setMessage(sprintf(
            "La clef #%s (%s) n'a pas été retournée après %s.\n\n" .
            "Emprunteur: %s\n" .
            "Plaque/Service: %s\n" .
            "Agent de prêt: %s %s\n" .
            "Prêtée le: %s",
            $key->getNumber(),
            $key->getDescription(),
            $durationText,
            $borrower,
            $plateOrService,
            $agent->getPrenom(),
            $agent->getNom(),
            $loan->getLoanedAt()->format('d/m/Y à H:i')
        ));
        $alert->setMetadata([
            'key_number' => $key->getNumber(),
            'key_description' => $key->getDescription(),
            'borrower' => $borrower,
            'plate_or_service' => $plateOrService,
            'agent_name' => $agent->getPrenom() . ' ' . $agent->getNom(),
            'loaned_at' => $loan->getLoanedAt()->format('d/m/Y H:i'),
            'duration_hours' => $hoursDiff,
            'duration_text' => $durationText,
            'loan_id' => $loan->getId(),
        ]);
        $alert->setActionUrl('/keys/loans/' . $loan->getId());
        $alert->setTriggeredBy($agent);

        $this->em->persist($alert);
        $this->em->flush();

        return $alert;
    }

    // ========================================
    // ALERTES TÂCHES
    // ========================================

    /**
     * Crée une alerte pour une tâche (rappel ou dépassée)
     */
    public function createTaskAlert(
        string $taskTitle,
        string $shift,
        \DateTimeInterface $scheduledAt,
        string $message,
        string $priority = 'medium'
    ): InternalAlert {
        $alert = new InternalAlert();
        $alert->setType('task');
        $alert->setPriority($priority);
        $alert->setTitle(sprintf('Tâche: %s', $taskTitle));
        $alert->setMessage($message);
        $alert->setMetadata([
            'task_title' => $taskTitle,
            'shift' => $shift,
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i'),
        ]);

        $this->em->persist($alert);
        $this->em->flush();

        return $alert;
    }

    /**
     * Crée une alerte pour une tâche NON FAITE
     */
    public function createTaskNotDoneAlert(
        string $taskTitle,
        string $shift,
        \DateTimeInterface $scheduledAt,
        string $agentName,
        ?int $taskId = null
    ): InternalAlert {
        $shiftLabel = $shift === 'DAY' ? 'Jour' : 'Nuit';

        $alert = new InternalAlert();
        $alert->setType('task');
        $alert->setPriority('high');
        $alert->setTitle(sprintf('Tâche NON FAITE: %s', $taskTitle));
        $alert->setMessage(sprintf(
            "La tâche \"%s\" n'a pas été effectuée.\n\n" .
            "Shift: %s\n" .
            "Heure prévue: %s\n" .
            "Marquée par: %s",
            $taskTitle,
            $shiftLabel,
            $scheduledAt->format('d/m/Y à H:i'),
            $agentName
        ));
        $alert->setMetadata([
            'task_title' => $taskTitle,
            'task_id' => $taskId,
            'shift' => $shift,
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i'),
            'agent_name' => $agentName,
            'status' => 'NON_FAIT',
        ]);

        if ($taskId) {
            $alert->setActionUrl('/tasks');
        }

        $this->em->persist($alert);
        $this->em->flush();

        return $alert;
    }

    // ========================================
    // ALERTES SOS/PANIQUE
    // ========================================

    /**
     * Crée une alerte SOS/Panique
     */
    public function createPanicAlert(User $triggeredBy, ?string $message = null): InternalAlert
    {
        $alert = new InternalAlert();
        $alert->setType('panic');
        $alert->setPriority('critical');
        $alert->setTitle(sprintf('🚨 ALERTE SOS - %s %s', $triggeredBy->getPrenom(), $triggeredBy->getNom()));
        $alert->setMessage($message ?? sprintf(
            "ALERTE SOS déclenchée par %s %s\n\nDate: %s",
            $triggeredBy->getPrenom(),
            $triggeredBy->getNom(),
            (new \DateTimeImmutable())->format('d/m/Y à H:i:s')
        ));
        $alert->setMetadata([
            'agent_name' => $triggeredBy->getPrenom() . ' ' . $triggeredBy->getNom(),
            'agent_email' => $triggeredBy->getEmail(),
            'agent_matricule' => $triggeredBy->getMatricule(),
        ]);
        $alert->setTriggeredBy($triggeredBy);

        $this->em->persist($alert);
        $this->em->flush();

        return $alert;
    }

    // ========================================
    // ALERTES PLANNING
    // ========================================

    /**
     * Crée une alerte planning
     */
    public function createPlanningAlert(
        string $title,
        string $message,
        ?User $targetUser = null,
        string $priority = 'low'
    ): InternalAlert {
        $alert = new InternalAlert();
        $alert->setType('planning');
        $alert->setPriority($priority);
        $alert->setTitle($title);
        $alert->setMessage($message);
        $alert->setTargetUser($targetUser);

        $this->em->persist($alert);
        $this->em->flush();

        return $alert;
    }

    // ========================================
    // ALERTES GÉNÉRALES
    // ========================================

    /**
     * Crée une alerte générale personnalisée
     */
    public function createAlert(
        string $type,
        string $priority,
        string $title,
        string $message,
        ?array $metadata = null,
        ?User $targetUser = null,
        ?User $triggeredBy = null,
        ?string $actionUrl = null
    ): InternalAlert {
        $alert = new InternalAlert();
        $alert->setType($type);
        $alert->setPriority($priority);
        $alert->setTitle($title);
        $alert->setMessage($message);
        $alert->setMetadata($metadata);
        $alert->setTargetUser($targetUser);
        $alert->setTriggeredBy($triggeredBy);
        $alert->setActionUrl($actionUrl);

        $this->em->persist($alert);
        $this->em->flush();

        return $alert;
    }

    // ========================================
    // GESTION DES ALERTES
    // ========================================

    /**
     * Marque une alerte comme lue
     */
    public function markAsRead(InternalAlert $alert): void
    {
        $alert->markAsRead();
        $this->em->flush();
    }

    /**
     * Marque toutes les alertes comme lues (pour un utilisateur optionnel)
     */
    public function markAllAsRead(?User $user = null): int
    {
        return $this->alertRepo->markAllAsRead($user);
    }

    /**
     * Récupère les alertes non lues
     *
     * @return InternalAlert[]
     */
    public function getUnreadAlerts(?User $user = null): array
    {
        return $this->alertRepo->findUnread($user);
    }

    /**
     * Compte les alertes non lues
     */
    public function countUnread(?User $user = null): int
    {
        return $this->alertRepo->countUnread($user);
    }

    /**
     * Récupère les alertes récentes
     *
     * @return InternalAlert[]
     */
    public function getRecentAlerts(int $limit = 50, ?User $user = null): array
    {
        return $this->alertRepo->findRecent($limit, $user);
    }

    /**
     * Récupère les alertes critiques non lues
     *
     * @return InternalAlert[]
     */
    public function getCriticalAlerts(?User $user = null): array
    {
        return $this->alertRepo->findCriticalUnread($user);
    }

    /**
     * Nettoie les anciennes alertes lues
     */
    public function cleanOldAlerts(int $daysOld = 30): int
    {
        return $this->alertRepo->deleteOldReadAlerts($daysOld);
    }
}
