<?php

namespace App\Entity;

use App\Repository\NicolinCountRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Comptage des containers Nicolin
 *
 * Workflow: DRAFT → VALIDATED (comptage interne) → COMPLETED (avec total Nicolin)
 */
#[ORM\Entity(repositoryClass: NicolinCountRepository::class)]
#[ORM\Table(name: 'nicolin_count')]
#[ORM\Index(columns: ['year', 'week'], name: 'idx_nicolin_year_week')]
#[ORM\Index(columns: ['status'], name: 'idx_nicolin_status')]
class NicolinCount
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_COMPLETED = 'completed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Date du comptage
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $countDate;

    /**
     * Numéro de semaine (1-53)
     */
    #[ORM\Column]
    private int $week;

    /**
     * Année
     */
    #[ORM\Column]
    private int $year;

    /**
     * Nombre de containers P1
     */
    #[ORM\Column(options: ['default' => 0])]
    private int $countP1 = 0;

    /**
     * Nombre de containers P2
     */
    #[ORM\Column(options: ['default' => 0])]
    private int $countP2 = 0;

    /**
     * Nombre de containers LOG
     */
    #[ORM\Column(options: ['default' => 0])]
    private int $countLog = 0;

    /**
     * Nombre de containers Station de lavage
     */
    #[ORM\Column(options: ['default' => 0])]
    private int $countWashStation = 0;

    /**
     * Total interne calculé (P1 + P2 + LOG + Station)
     */
    #[ORM\Column(options: ['default' => 0])]
    private int $totalInternal = 0;

    /**
     * Total compté par Nicolin (mercredi matin)
     */
    #[ORM\Column(nullable: true)]
    private ?int $totalNicolin = null;

    /**
     * Écart (totalInternal - totalNicolin)
     */
    #[ORM\Column(nullable: true)]
    private ?int $difference = null;

    /**
     * Statut: draft, validated, completed
     */
    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_DRAFT;

    /**
     * Notes/observations
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * Utilisateur qui a créé le comptage
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $createdBy;

    /**
     * Date de création
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * Utilisateur qui a validé le comptage interne
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $validatedBy = null;

    /**
     * Date de validation interne
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    /**
     * Utilisateur qui a validé avec le total Nicolin
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $completedBy = null;

    /**
     * Date de validation finale
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    /**
     * Chemin du PDF généré
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pdfPath = null;

    public function __construct()
    {
        $this->countDate = new \DateTimeImmutable();
        $this->createdAt = new \DateTimeImmutable();
        $this->week = (int) $this->countDate->format('W');
        $this->year = (int) $this->countDate->format('Y');
    }

    // ========================================
    // GETTERS & SETTERS
    // ========================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCountDate(): \DateTimeImmutable
    {
        return $this->countDate;
    }

    public function setCountDate(\DateTimeImmutable $countDate): self
    {
        $this->countDate = $countDate;
        $this->week = (int) $countDate->format('W');
        $this->year = (int) $countDate->format('Y');
        return $this;
    }

    public function getWeek(): int
    {
        return $this->week;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function getCountP1(): int
    {
        return $this->countP1;
    }

    public function setCountP1(int $countP1): self
    {
        $this->countP1 = $countP1;
        $this->calculateTotalInternal();
        return $this;
    }

    public function getCountP2(): int
    {
        return $this->countP2;
    }

    public function setCountP2(int $countP2): self
    {
        $this->countP2 = $countP2;
        $this->calculateTotalInternal();
        return $this;
    }

    public function getCountLog(): int
    {
        return $this->countLog;
    }

    public function setCountLog(int $countLog): self
    {
        $this->countLog = $countLog;
        $this->calculateTotalInternal();
        return $this;
    }

    public function getCountWashStation(): int
    {
        return $this->countWashStation;
    }

    public function setCountWashStation(int $countWashStation): self
    {
        $this->countWashStation = $countWashStation;
        $this->calculateTotalInternal();
        return $this;
    }

    public function getTotalInternal(): int
    {
        return $this->totalInternal;
    }

    public function getTotalNicolin(): ?int
    {
        return $this->totalNicolin;
    }

    public function setTotalNicolin(?int $totalNicolin): self
    {
        $this->totalNicolin = $totalNicolin;
        $this->calculateDifference();
        return $this;
    }

    public function getDifference(): ?int
    {
        return $this->difference;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;
        return $this;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getValidatedBy(): ?User
    {
        return $this->validatedBy;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function getCompletedBy(): ?User
    {
        return $this->completedBy;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function getPdfPath(): ?string
    {
        return $this->pdfPath;
    }

    public function setPdfPath(?string $pdfPath): self
    {
        $this->pdfPath = $pdfPath;
        return $this;
    }

    // ========================================
    // STATUS HELPERS
    // ========================================

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isValidated(): bool
    {
        return $this->status === self::STATUS_VALIDATED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function canEdit(): bool
    {
        return $this->isDraft();
    }

    public function canAddNicolinTotal(): bool
    {
        return $this->isValidated();
    }

    public function canComplete(): bool
    {
        return $this->isValidated() && $this->totalNicolin !== null;
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Brouillon',
            self::STATUS_VALIDATED => 'Validé',
            self::STATUS_COMPLETED => 'Complété',
            default => $this->status,
        };
    }

    public function getStatusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'badge-warning',
            self::STATUS_VALIDATED => 'badge-info',
            self::STATUS_COMPLETED => 'badge-success',
            default => 'badge-secondary',
        };
    }

    // ========================================
    // CALCULATIONS
    // ========================================

    public function calculateTotalInternal(): void
    {
        $this->totalInternal = $this->countP1 + $this->countP2 + $this->countLog + $this->countWashStation;
        $this->calculateDifference();
    }

    public function calculateDifference(): void
    {
        if ($this->totalNicolin !== null) {
            $this->difference = $this->totalInternal - $this->totalNicolin;
        } else {
            $this->difference = null;
        }
    }

    // ========================================
    // ACTIONS
    // ========================================

    /**
     * Valide le comptage interne
     */
    public function validate(User $user): void
    {
        if (!$this->isDraft()) {
            throw new \RuntimeException('Ce comptage ne peut plus être validé');
        }

        $this->status = self::STATUS_VALIDATED;
        $this->validatedBy = $user;
        $this->validatedAt = new \DateTimeImmutable();
    }

    /**
     * Complète le comptage avec le total Nicolin
     */
    public function complete(User $user): void
    {
        if (!$this->canComplete()) {
            throw new \RuntimeException('Ce comptage ne peut pas être complété (total Nicolin manquant ou statut incorrect)');
        }

        $this->status = self::STATUS_COMPLETED;
        $this->completedBy = $user;
        $this->completedAt = new \DateTimeImmutable();
    }

    // ========================================
    // DISPLAY HELPERS
    // ========================================

    public function getWeekLabel(): string
    {
        return sprintf('Semaine %d - %d', $this->week, $this->year);
    }

    public function getDifferenceClass(): string
    {
        if ($this->difference === null) {
            return '';
        }

        if ($this->difference === 0) {
            return 'text-success';
        }

        return $this->difference > 0 ? 'text-warning' : 'text-danger';
    }

    public function getDifferenceLabel(): string
    {
        if ($this->difference === null) {
            return '-';
        }

        if ($this->difference === 0) {
            return 'Aucun écart';
        }

        $sign = $this->difference > 0 ? '+' : '';
        return sprintf('%s%d container(s)', $sign, $this->difference);
    }
}
