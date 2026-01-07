<?php

namespace App\Entity;

use App\Repository\InternalAlertRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InternalAlertRepository::class)]
#[ORM\Table(name: 'internal_alerts')]
#[ORM\Index(columns: ['created_at'], name: 'idx_alert_created')]
#[ORM\Index(columns: ['type'], name: 'idx_alert_type')]
#[ORM\Index(columns: ['is_read'], name: 'idx_alert_read')]
class InternalAlert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Type d'alerte
     * - key_loan: Alerte prêt de clef
     * - task: Alerte tâche
     * - panic: Alerte SOS/Panique
     * - planning: Alerte planning
     * - incident: Alerte incident
     * - general: Alerte générale
     */
    #[ORM\Column(length: 50)]
    private string $type;

    /**
     * Niveau de priorité
     * - low: Faible (info)
     * - medium: Moyenne (warning)
     * - high: Haute (important)
     * - critical: Critique (danger)
     */
    #[ORM\Column(length: 20)]
    private string $priority = 'medium';

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(type: Types::TEXT)]
    private string $message;

    /**
     * Données supplémentaires au format JSON
     * Exemple pour key_loan:
     * {
     *   "key_number": "101",
     *   "borrower": "John Doe",
     *   "duration": "2h15",
     *   "agent": "Agent Smith"
     * }
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $metadata = null;

    #[ORM\Column]
    private bool $isRead = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $readAt = null;

    /**
     * Utilisateur concerné par l'alerte (optionnel)
     * Si null, alerte globale visible par tous les admins
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $targetUser = null;

    /**
     * Utilisateur ayant déclenché l'alerte (optionnel)
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $triggeredBy = null;

    /**
     * Lien direct vers l'entité concernée (optionnel)
     * Exemple: "/admin/key-loans/123"
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $actionUrl = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // ========================================
    // Getters & Setters
    // ========================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getPriority(): string
    {
        return $this->priority;
    }

    public function setPriority(string $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): self
    {
        $this->isRead = $isRead;
        if ($isRead && !$this->readAt) {
            $this->readAt = new \DateTimeImmutable();
        }
        return $this;
    }

    public function markAsRead(): self
    {
        $this->isRead = true;
        $this->readAt = new \DateTimeImmutable();
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getReadAt(): ?\DateTimeImmutable
    {
        return $this->readAt;
    }

    public function setReadAt(?\DateTimeImmutable $readAt): self
    {
        $this->readAt = $readAt;
        return $this;
    }

    public function getTargetUser(): ?User
    {
        return $this->targetUser;
    }

    public function setTargetUser(?User $targetUser): self
    {
        $this->targetUser = $targetUser;
        return $this;
    }

    public function getTriggeredBy(): ?User
    {
        return $this->triggeredBy;
    }

    public function setTriggeredBy(?User $triggeredBy): self
    {
        $this->triggeredBy = $triggeredBy;
        return $this;
    }

    public function getActionUrl(): ?string
    {
        return $this->actionUrl;
    }

    public function setActionUrl(?string $actionUrl): self
    {
        $this->actionUrl = $actionUrl;
        return $this;
    }

    // ========================================
    // Helper Methods
    // ========================================

    public function getPriorityLabel(): string
    {
        return match ($this->priority) {
            'low' => 'Faible',
            'medium' => 'Moyenne',
            'high' => 'Haute',
            'critical' => 'Critique',
            default => 'Inconnue',
        };
    }

    public function getPriorityIcon(): string
    {
        return match ($this->priority) {
            'low' => 'fa-info-circle',
            'medium' => 'fa-exclamation-circle',
            'high' => 'fa-exclamation-triangle',
            'critical' => 'fa-radiation-alt',
            default => 'fa-question-circle',
        };
    }

    public function getTypeLabel(): string
    {
        return match ($this->type) {
            'key_loan' => 'Prêt de Clef',
            'task' => 'Tâche',
            'panic' => 'Alerte SOS',
            'planning' => 'Planning',
            'incident' => 'Incident',
            'general' => 'Général',
            default => 'Autre',
        };
    }

    public function getTypeIcon(): string
    {
        return match ($this->type) {
            'key_loan' => 'fa-key',
            'task' => 'fa-tasks',
            'panic' => 'fa-exclamation-triangle',
            'planning' => 'fa-calendar-alt',
            'incident' => 'fa-file-alt',
            'general' => 'fa-bell',
            default => 'fa-info',
        };
    }

    /**
     * Retourne la durée écoulée depuis la création de l'alerte
     */
    public function getTimeAgo(): string
    {
        $now = new \DateTimeImmutable();
        $diff = $now->getTimestamp() - $this->createdAt->getTimestamp();

        if ($diff < 60) {
            return 'À l\'instant';
        }
        if ($diff < 3600) {
            $minutes = floor($diff / 60);
            return $minutes . ' min';
        }
        if ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . 'h';
        }
        $days = floor($diff / 86400);
        return $days . 'j';
    }
}
