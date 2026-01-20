<?php

namespace App\Entity;

use App\Repository\TimeOffRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TimeOffRepository::class)]
#[ORM\Table(name: 'time_off')]
#[ORM\Index(columns: ['status'], name: 'idx_time_off_status')]
#[ORM\Index(columns: ['start_date'], name: 'idx_time_off_start')]
#[ORM\Index(columns: ['end_date'], name: 'idx_time_off_end')]
#[ORM\Index(columns: ['user_id', 'status'], name: 'idx_time_off_user_status')]
#[ORM\HasLifecycleCallbacks]
class TimeOff
{
    public const TYPE_CP = 'CP';
    public const TYPE_RTT = 'RTT';
    public const TYPE_MALADIE = 'MALADIE';
    public const TYPE_SANS_SOLDE = 'SANS_SOLDE';
    public const TYPE_FORMATION = 'FORMATION';
    public const TYPE_AUTRE = 'AUTRE';

    public const TYPES = [
        self::TYPE_CP => 'Congés Payés',
        self::TYPE_RTT => 'RTT',
        self::TYPE_MALADIE => 'Maladie',
        self::TYPE_SANS_SOLDE => 'Sans solde',
        self::TYPE_FORMATION => 'Formation',
        self::TYPE_AUTRE => 'Autre',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'En attente',
        self::STATUS_APPROVED => 'Approuvé',
        self::STATUS_REJECTED => 'Refusé',
        self::STATUS_CANCELLED => 'Annulé',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotNull]
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'timeOffs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[Assert\NotNull]
    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $startDate = null;

    #[Assert\NotNull]
    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $endDate = null;

    #[Assert\Choice(choices: [
        self::TYPE_CP,
        self::TYPE_RTT,
        self::TYPE_MALADIE,
        self::TYPE_SANS_SOLDE,
        self::TYPE_FORMATION,
        self::TYPE_AUTRE
    ])]
    #[ORM\Column(length: 50)]
    private ?string $type = self::TYPE_CP;

    #[Assert\Choice(choices: [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED
    ])]
    #[ORM\Column(length: 20)]
    private ?string $status = self::STATUS_PENDING;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rejectionReason = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $approvedBy = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $approvedAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeInterface $startDate): static
    {
        $this->startDate = $startDate;
        return $this;
    }

    public function getEndDate(): ?\DateTimeInterface
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeInterface $endDate): static
    {
        $this->endDate = $endDate;
        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;
        return $this;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function setRejectionReason(?string $rejectionReason): static
    {
        $this->rejectionReason = $rejectionReason;
        return $this;
    }

    public function getApprovedBy(): ?User
    {
        return $this->approvedBy;
    }

    public function setApprovedBy(?User $approvedBy): static
    {
        $this->approvedBy = $approvedBy;
        return $this;
    }

    public function getApprovedAt(): ?\DateTimeImmutable
    {
        return $this->approvedAt;
    }

    public function setApprovedAt(?\DateTimeImmutable $approvedAt): static
    {
        $this->approvedAt = $approvedAt;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /**
     * Calcule le nombre de jours de congé
     */
    public function getDaysCount(): int
    {
        if (!$this->startDate || !$this->endDate) {
            return 0;
        }

        $diff = $this->startDate->diff($this->endDate);
        return $diff->days + 1; // +1 pour inclure le jour de fin
    }

    /**
     * Vérifie si le congé est en attente
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Vérifie si le congé est approuvé
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * Vérifie si le congé est refusé
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Retourne le libellé du type
     */
    public function getTypeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * Retourne le libellé du statut
     */
    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Approuve le congé
     */
    public function approve(User $approver): void
    {
        $this->status = self::STATUS_APPROVED;
        $this->approvedBy = $approver;
        $this->approvedAt = new \DateTimeImmutable();
    }

    /**
     * Refuse le congé
     */
    public function reject(User $approver, string $reason = null): void
    {
        $this->status = self::STATUS_REJECTED;
        $this->approvedBy = $approver;
        $this->approvedAt = new \DateTimeImmutable();
        if ($reason) {
            $this->rejectionReason = $reason;
        }
    }

    /**
     * Annule le congé
     */
    public function cancel(): void
    {
        $this->status = self::STATUS_CANCELLED;
    }
}
