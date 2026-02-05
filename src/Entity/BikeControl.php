<?php

namespace App\Entity;

use App\Repository\BikeControlRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BikeControlRepository::class)]
#[ORM\Table(name: 'bike_control')]
#[ORM\HasLifecycleCallbacks]
class BikeControl
{
    public const SHIFT_DAY = 'jour';
    public const SHIFT_NIGHT = 'nuit';

    public const STATUS_OK = 'ok';
    public const STATUS_ISSUES = 'issues';
    public const STATUS_PENDING = 'pending';

    // Liste des parties du vélo à contrôler
    public const PARTS = [
        'freins_avant' => 'Freins avant',
        'freins_arriere' => 'Freins arrière',
        'pneu_avant' => 'Pneu avant',
        'pneu_arriere' => 'Pneu arrière',
        'chaine' => 'Chaîne',
        'derailleur' => 'Dérailleur',
        'guidon' => 'Guidon',
        'selle' => 'Selle',
        'pedales' => 'Pédales',
        'eclairage_avant' => 'Éclairage avant',
        'eclairage_arriere' => 'Éclairage arrière',
        'sonnette' => 'Sonnette',
        'cadre' => 'Cadre',
        'roue_avant' => 'Roue avant',
        'roue_arriere' => 'Roue arrière',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $controlledBy = null;

    #[ORM\Column(length: 10)]
    private ?string $shift = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $controlledAt = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $controlDate = null;

    #[ORM\Column]
    private ?int $bikeNumber = null;

    #[ORM\Column(length: 20)]
    private ?string $status = self::STATUS_PENDING;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $issues = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 36)]
    private ?string $sessionId = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $closedBy = null;

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        if ($this->controlledAt === null) {
            $this->controlledAt = new \DateTimeImmutable();
        }
        if ($this->controlDate === null) {
            $this->controlDate = new \DateTime('today');
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getControlledBy(): ?User
    {
        return $this->controlledBy;
    }

    public function setControlledBy(?User $controlledBy): static
    {
        $this->controlledBy = $controlledBy;
        return $this;
    }

    public function getShift(): ?string
    {
        return $this->shift;
    }

    public function setShift(string $shift): static
    {
        $this->shift = $shift;
        return $this;
    }

    public function getShiftLabel(): string
    {
        return match ($this->shift) {
            self::SHIFT_DAY => 'Jour',
            self::SHIFT_NIGHT => 'Nuit',
            default => $this->shift,
        };
    }

    public function getControlledAt(): ?\DateTimeImmutable
    {
        return $this->controlledAt;
    }

    public function setControlledAt(\DateTimeImmutable $controlledAt): static
    {
        $this->controlledAt = $controlledAt;
        return $this;
    }

    public function getControlDate(): ?\DateTimeInterface
    {
        return $this->controlDate;
    }

    public function setControlDate(\DateTimeInterface $controlDate): static
    {
        $this->controlDate = $controlDate;
        return $this;
    }

    public function getBikeNumber(): ?int
    {
        return $this->bikeNumber;
    }

    public function setBikeNumber(int $bikeNumber): static
    {
        $this->bikeNumber = $bikeNumber;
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

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_OK => 'OK',
            self::STATUS_ISSUES => 'Problèmes',
            self::STATUS_PENDING => 'En attente',
            default => $this->status,
        };
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_OK => 'bg-success',
            self::STATUS_ISSUES => 'bg-danger',
            self::STATUS_PENDING => 'bg-secondary',
            default => 'bg-secondary',
        };
    }

    public function isOk(): bool
    {
        return $this->status === self::STATUS_OK;
    }

    public function hasIssues(): bool
    {
        return $this->status === self::STATUS_ISSUES;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function getIssues(): ?array
    {
        return $this->issues;
    }

    public function setIssues(?array $issues): static
    {
        $this->issues = $issues;
        return $this;
    }

    public function getIssuesLabels(): array
    {
        if (empty($this->issues)) {
            return [];
        }

        $labels = [];
        foreach ($this->issues as $issueKey) {
            if (isset(self::PARTS[$issueKey])) {
                $labels[] = self::PARTS[$issueKey];
            }
        }
        return $labels;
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

    public function getSessionId(): ?string
    {
        return $this->sessionId;
    }

    public function setSessionId(string $sessionId): static
    {
        $this->sessionId = $sessionId;
        return $this;
    }

    public function markAsOk(): static
    {
        $this->status = self::STATUS_OK;
        $this->issues = null;
        $this->controlledAt = new \DateTimeImmutable();
        return $this;
    }

    public function markWithIssues(array $issues): static
    {
        $this->status = self::STATUS_ISSUES;
        $this->issues = $issues;
        $this->controlledAt = new \DateTimeImmutable();
        return $this;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function setClosedAt(?\DateTimeImmutable $closedAt): static
    {
        $this->closedAt = $closedAt;
        return $this;
    }

    public function getClosedBy(): ?User
    {
        return $this->closedBy;
    }

    public function setClosedBy(?User $closedBy): static
    {
        $this->closedBy = $closedBy;
        return $this;
    }

    public function isClosed(): bool
    {
        return $this->closedAt !== null;
    }
}
