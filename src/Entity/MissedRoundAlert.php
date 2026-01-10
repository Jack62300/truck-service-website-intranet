<?php

namespace App\Entity;

use App\Repository\MissedRoundAlertRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MissedRoundAlertRepository::class)]
#[ORM\Table(name: 'missed_round_alert')]
#[ORM\Index(columns: ['missed_date'], name: 'idx_missed_round_date')]
#[ORM\Index(columns: ['scheduled_round_id'], name: 'idx_missed_round_scheduled')]
#[ORM\Index(columns: ['resolved_at'], name: 'idx_missed_round_resolved')]
class MissedRoundAlert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ScheduledRound::class, inversedBy: 'missedAlerts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?ScheduledRound $scheduledRound = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $missedDate = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    private ?\DateTimeImmutable $scheduledTime = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $alertSentAt = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $notificationSent = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $emailSent = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $resolvedBy = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    public function __construct()
    {
        $this->alertSentAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getScheduledRound(): ?ScheduledRound
    {
        return $this->scheduledRound;
    }

    public function setScheduledRound(?ScheduledRound $scheduledRound): static
    {
        $this->scheduledRound = $scheduledRound;

        return $this;
    }

    public function getMissedDate(): ?\DateTimeImmutable
    {
        return $this->missedDate;
    }

    public function setMissedDate(\DateTimeImmutable $missedDate): static
    {
        $this->missedDate = $missedDate;

        return $this;
    }

    public function getScheduledTime(): ?\DateTimeImmutable
    {
        return $this->scheduledTime;
    }

    public function setScheduledTime(\DateTimeImmutable $scheduledTime): static
    {
        $this->scheduledTime = $scheduledTime;

        return $this;
    }

    public function getAlertSentAt(): ?\DateTimeImmutable
    {
        return $this->alertSentAt;
    }

    public function setAlertSentAt(\DateTimeImmutable $alertSentAt): static
    {
        $this->alertSentAt = $alertSentAt;

        return $this;
    }

    public function isNotificationSent(): bool
    {
        return $this->notificationSent;
    }

    public function setNotificationSent(bool $notificationSent): static
    {
        $this->notificationSent = $notificationSent;

        return $this;
    }

    public function isEmailSent(): bool
    {
        return $this->emailSent;
    }

    public function setEmailSent(bool $emailSent): static
    {
        $this->emailSent = $emailSent;

        return $this;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function setResolvedAt(?\DateTimeImmutable $resolvedAt): static
    {
        $this->resolvedAt = $resolvedAt;

        return $this;
    }

    public function getResolvedBy(): ?User
    {
        return $this->resolvedBy;
    }

    public function setResolvedBy(?User $resolvedBy): static
    {
        $this->resolvedBy = $resolvedBy;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function isResolved(): bool
    {
        return $this->resolvedAt !== null;
    }

    public function resolve(User $user, ?string $notes = null): void
    {
        $this->resolvedAt = new \DateTimeImmutable();
        $this->resolvedBy = $user;
        if ($notes) {
            $this->notes = $notes;
        }
    }

    public function getRouteName(): string
    {
        return $this->scheduledRound && $this->scheduledRound->getRoute()
            ? $this->scheduledRound->getRoute()->getName()
            : 'N/A';
    }

    public function getAgentNames(): string
    {
        return $this->scheduledRound ? $this->scheduledRound->getAgentNames() : 'N/A';
    }
}
