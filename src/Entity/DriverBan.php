<?php

namespace App\Entity;

use App\Repository\DriverBanRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DriverBanRepository::class)]
#[ORM\Table(name: 'driver_ban')]
#[ORM\Index(columns: ['plate'], name: 'idx_driver_ban_plate')]
#[ORM\Index(columns: ['status'], name: 'idx_driver_ban_status')]
#[ORM\Index(columns: ['expires_at'], name: 'idx_driver_ban_expires')]
#[ORM\HasLifecycleCallbacks]
class DriverBan
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_PENDING => 'En attente',
        self::STATUS_APPROVED => 'Approuvé',
        self::STATUS_REJECTED => 'Refusé',
        self::STATUS_ARCHIVED => 'Archivé',
    ];

    public const DURATION_UNIT_MONTHS = 'months';
    public const DURATION_UNIT_YEARS = 'years';

    public const DURATION_UNITS = [
        self::DURATION_UNIT_MONTHS => 'Mois',
        self::DURATION_UNIT_YEARS => 'Années',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'La plaque est obligatoire')]
    #[Assert\Length(max: 20)]
    private string $plate = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom de la compagnie est obligatoire')]
    #[Assert\Length(max: 255)]
    private string $company = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoFilename = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(max: 100)]
    private string $lastName = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    #[Assert\Length(max: 100)]
    private string $firstName = '';

    #[ORM\Column(nullable: true)]
    private ?int $duration = null;

    #[ORM\Column(length: 10, nullable: true)]
    #[Assert\Choice(choices: [self::DURATION_UNIT_MONTHS, self::DURATION_UNIT_YEARS])]
    private ?string $durationUnit = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La raison est obligatoire')]
    #[Assert\Length(min: 10, minMessage: 'La raison doit contenir au moins {{ limit }} caractères')]
    private string $reason = '';

    #[Assert\Choice(choices: [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_ARCHIVED
    ])]
    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $createdBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $validatedBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rejectionReason = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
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

    // === GETTERS / SETTERS ===

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlate(): string
    {
        return $this->plate;
    }

    public function setPlate(string $plate): static
    {
        $this->plate = strtoupper(trim($plate));
        return $this;
    }

    public function getCompany(): string
    {
        return $this->company;
    }

    public function setCompany(string $company): static
    {
        $this->company = $company;
        return $this;
    }

    public function getPhotoFilename(): ?string
    {
        return $this->photoFilename;
    }

    public function setPhotoFilename(?string $photoFilename): static
    {
        $this->photoFilename = $photoFilename;
        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;
        return $this;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;
        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(?int $duration): static
    {
        $this->duration = $duration;
        return $this;
    }

    public function getDurationUnit(): ?string
    {
        return $this->durationUnit;
    }

    public function setDurationUnit(?string $durationUnit): static
    {
        $this->durationUnit = $durationUnit;
        return $this;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function setReason(string $reason): static
    {
        $this->reason = $reason;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getValidatedBy(): ?User
    {
        return $this->validatedBy;
    }

    public function setValidatedBy(?User $validatedBy): static
    {
        $this->validatedBy = $validatedBy;
        return $this;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(?\DateTimeImmutable $validatedAt): static
    {
        $this->validatedAt = $validatedAt;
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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    // === HELPER METHODS ===

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    public function isIndefinite(): bool
    {
        return $this->duration === null;
    }

    public function isExpired(): bool
    {
        if ($this->expiresAt === null) {
            return false;
        }
        return $this->expiresAt < new \DateTimeImmutable();
    }

    public function isActive(): bool
    {
        return $this->isApproved() && !$this->isExpired();
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getDurationLabel(): string
    {
        if ($this->isIndefinite()) {
            return 'Indéfini';
        }
        $unit = self::DURATION_UNITS[$this->durationUnit] ?? $this->durationUnit;
        return $this->duration . ' ' . strtolower($unit);
    }

    public function getDriverFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    /**
     * Approuve la demande de bannissement
     */
    public function approve(User $validator): void
    {
        $this->status = self::STATUS_APPROVED;
        $this->validatedBy = $validator;
        $this->validatedAt = new \DateTimeImmutable();

        // Calcul de la date d'expiration si durée définie
        if ($this->duration !== null && $this->durationUnit !== null) {
            $interval = match ($this->durationUnit) {
                self::DURATION_UNIT_MONTHS => new \DateInterval("P{$this->duration}M"),
                self::DURATION_UNIT_YEARS => new \DateInterval("P{$this->duration}Y"),
                default => null,
            };
            if ($interval) {
                $this->expiresAt = $this->validatedAt->add($interval);
            }
        }
    }

    /**
     * Refuse la demande de bannissement
     */
    public function reject(User $validator, ?string $reason = null): void
    {
        $this->status = self::STATUS_REJECTED;
        $this->validatedBy = $validator;
        $this->validatedAt = new \DateTimeImmutable();
        if ($reason) {
            $this->rejectionReason = $reason;
        }
    }

    /**
     * Archive le bannissement expiré
     */
    public function archive(): void
    {
        $this->status = self::STATUS_ARCHIVED;
    }
}
