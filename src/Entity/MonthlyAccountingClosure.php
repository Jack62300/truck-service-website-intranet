<?php

namespace App\Entity;

use App\Repository\MonthlyAccountingClosureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Clôture mensuelle du cahier de comptabilité
 *
 * Chaque mois doit être clôturé manuellement pour valider les écritures.
 * Une fois clôturé, le mois ne peut plus être modifié (pas d'ajout/modification d'écritures).
 */
#[ORM\Entity(repositoryClass: MonthlyAccountingClosureRepository::class)]
#[ORM\Table(name: 'monthly_accounting_closures')]
#[ORM\Index(columns: ['year', 'month'], name: 'idx_closure_period')]
#[ORM\UniqueConstraint(name: 'unique_year_month', columns: ['year', 'month'])]
class MonthlyAccountingClosure
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Année de clôture
     */
    #[ORM\Column]
    private int $year;

    /**
     * Mois de clôture (1-12)
     */
    #[ORM\Column]
    private int $month;

    /**
     * Date de début de la période
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $periodStart;

    /**
     * Date de fin de la période
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $periodEnd;

    /**
     * Total des recettes du mois
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalRecettes = '0.00';

    /**
     * Total des dépenses du mois
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalDepenses = '0.00';

    /**
     * Solde du mois (recettes - dépenses)
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $balance = '0.00';

    /**
     * Nombre d'écritures dans le mois
     */
    #[ORM\Column]
    private int $entryCount = 0;

    /**
     * Nombre d'écritures annulées
     */
    #[ORM\Column]
    private int $cancelledEntryCount = 0;

    /**
     * Le mois est-il clôturé ?
     */
    #[ORM\Column]
    private bool $isClosed = false;

    /**
     * Date de clôture
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    /**
     * Utilisateur ayant effectué la clôture
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $closedBy = null;

    /**
     * Notes de clôture
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $closureNotes = null;

    /**
     * Date de création de l'enregistrement
     */
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Clôture le mois
     */
    public function close(User $user, ?string $notes = null): void
    {
        if ($this->isClosed) {
            throw new \RuntimeException('Ce mois est déjà clôturé');
        }

        $this->isClosed = true;
        $this->closedAt = new \DateTimeImmutable();
        $this->closedBy = $user;
        $this->closureNotes = $notes;
    }

    /**
     * Rouvre le mois (en cas d'erreur, réservé aux administrateurs)
     */
    public function reopen(): void
    {
        $this->isClosed = false;
        $this->closedAt = null;
        // Note: on conserve closedBy et closureNotes pour l'audit
    }

    /**
     * Retourne le nom de la période (ex: "Janvier 2026")
     */
    public function getPeriodName(): string
    {
        $months = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];

        return $months[$this->month] . ' ' . $this->year;
    }

    /**
     * Retourne le nom court de la période (ex: "01/2026")
     */
    public function getPeriodShort(): string
    {
        return sprintf('%02d/%d', $this->month, $this->year);
    }

    // ========================================
    // GETTERS & SETTERS
    // ========================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function setYear(int $year): self
    {
        $this->year = $year;
        return $this;
    }

    public function getMonth(): int
    {
        return $this->month;
    }

    public function setMonth(int $month): self
    {
        if ($month < 1 || $month > 12) {
            throw new \InvalidArgumentException('Le mois doit être entre 1 et 12');
        }
        $this->month = $month;
        return $this;
    }

    public function getPeriodStart(): \DateTimeImmutable
    {
        return $this->periodStart;
    }

    public function setPeriodStart(\DateTimeImmutable $periodStart): self
    {
        $this->periodStart = $periodStart;
        return $this;
    }

    public function getPeriodEnd(): \DateTimeImmutable
    {
        return $this->periodEnd;
    }

    public function setPeriodEnd(\DateTimeImmutable $periodEnd): self
    {
        $this->periodEnd = $periodEnd;
        return $this;
    }

    public function getTotalRecettes(): string
    {
        return $this->totalRecettes;
    }

    public function setTotalRecettes(string $totalRecettes): self
    {
        $this->totalRecettes = $totalRecettes;
        return $this;
    }

    public function getTotalDepenses(): string
    {
        return $this->totalDepenses;
    }

    public function setTotalDepenses(string $totalDepenses): self
    {
        $this->totalDepenses = $totalDepenses;
        return $this;
    }

    public function getBalance(): string
    {
        return $this->balance;
    }

    public function setBalance(string $balance): self
    {
        $this->balance = $balance;
        return $this;
    }

    public function getEntryCount(): int
    {
        return $this->entryCount;
    }

    public function setEntryCount(int $entryCount): self
    {
        $this->entryCount = $entryCount;
        return $this;
    }

    public function getCancelledEntryCount(): int
    {
        return $this->cancelledEntryCount;
    }

    public function setCancelledEntryCount(int $cancelledEntryCount): self
    {
        $this->cancelledEntryCount = $cancelledEntryCount;
        return $this;
    }

    public function isClosed(): bool
    {
        return $this->isClosed;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function getClosedBy(): ?User
    {
        return $this->closedBy;
    }

    public function getClosureNotes(): ?string
    {
        return $this->closureNotes;
    }

    public function setClosureNotes(?string $closureNotes): self
    {
        $this->closureNotes = $closureNotes;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
