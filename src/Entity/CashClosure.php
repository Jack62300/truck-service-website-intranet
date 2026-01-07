<?php

namespace App\Entity;

use App\Repository\CashClosureRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Clôture de caisse - Snapshot pour fin de poste
 *
 * Sauvegarde l'état de la caisse à un instant T sans la réinitialiser
 */
#[ORM\Entity(repositoryClass: CashClosureRepository::class)]
#[ORM\Table(name: 'cash_closures')]
#[ORM\Index(columns: ['closure_date'], name: 'idx_closure_date')]
class CashClosure
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Date/heure de la clôture
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $closureDate;

    /**
     * Utilisateur ayant effectué la clôture
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $closedBy;

    // ========================================
    // SNAPSHOT DE LA CAISSE
    // ========================================

    /**
     * Total espèces comptées
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalCash;

    /**
     * Total cahier comptable
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalBook;

    /**
     * Écart (différence caisse - cahier)
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $difference;

    /**
     * Total recettes de la période
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalRecettes;

    /**
     * Total dépenses de la période
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalDepenses;

    /**
     * Nombre d'écritures de la période
     */
    #[ORM\Column]
    private int $entriesCount;

    // ========================================
    // DÉTAIL DU COMPTAGE
    // ========================================

    #[ORM\Column]
    private int $coins001 = 0;

    #[ORM\Column]
    private int $coins002 = 0;

    #[ORM\Column]
    private int $coins005 = 0;

    #[ORM\Column]
    private int $coins010 = 0;

    #[ORM\Column]
    private int $coins020 = 0;

    #[ORM\Column]
    private int $coins050 = 0;

    #[ORM\Column]
    private int $coins100 = 0;

    #[ORM\Column]
    private int $coins200 = 0;

    #[ORM\Column]
    private int $bills005 = 0;

    #[ORM\Column]
    private int $bills010 = 0;

    #[ORM\Column]
    private int $bills020 = 0;

    #[ORM\Column]
    private int $bills050 = 0;

    #[ORM\Column]
    private int $bills100 = 0;

    #[ORM\Column]
    private int $bills200 = 0;

    #[ORM\Column]
    private int $bills500 = 0;

    /**
     * Chemin du PDF généré
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pdfPath = null;

    /**
     * Notes de clôture
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->closureDate = new \DateTimeImmutable();
    }

    // ========================================
    // GETTERS & SETTERS
    // ========================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClosureDate(): \DateTimeImmutable
    {
        return $this->closureDate;
    }

    public function setClosureDate(\DateTimeImmutable $closureDate): self
    {
        $this->closureDate = $closureDate;
        return $this;
    }

    public function getClosedBy(): User
    {
        return $this->closedBy;
    }

    public function setClosedBy(User $closedBy): self
    {
        $this->closedBy = $closedBy;
        return $this;
    }

    public function getTotalCash(): string
    {
        return $this->totalCash;
    }

    public function setTotalCash(string $totalCash): self
    {
        $this->totalCash = $totalCash;
        return $this;
    }

    public function getTotalBook(): string
    {
        return $this->totalBook;
    }

    public function setTotalBook(string $totalBook): self
    {
        $this->totalBook = $totalBook;
        return $this;
    }

    public function getDifference(): string
    {
        return $this->difference;
    }

    public function setDifference(string $difference): self
    {
        $this->difference = $difference;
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

    public function getEntriesCount(): int
    {
        return $this->entriesCount;
    }

    public function setEntriesCount(int $entriesCount): self
    {
        $this->entriesCount = $entriesCount;
        return $this;
    }

    // Getters & Setters pour les pièces
    public function getCoins001(): int { return $this->coins001; }
    public function setCoins001(int $coins001): self { $this->coins001 = $coins001; return $this; }

    public function getCoins002(): int { return $this->coins002; }
    public function setCoins002(int $coins002): self { $this->coins002 = $coins002; return $this; }

    public function getCoins005(): int { return $this->coins005; }
    public function setCoins005(int $coins005): self { $this->coins005 = $coins005; return $this; }

    public function getCoins010(): int { return $this->coins010; }
    public function setCoins010(int $coins010): self { $this->coins010 = $coins010; return $this; }

    public function getCoins020(): int { return $this->coins020; }
    public function setCoins020(int $coins020): self { $this->coins020 = $coins020; return $this; }

    public function getCoins050(): int { return $this->coins050; }
    public function setCoins050(int $coins050): self { $this->coins050 = $coins050; return $this; }

    public function getCoins100(): int { return $this->coins100; }
    public function setCoins100(int $coins100): self { $this->coins100 = $coins100; return $this; }

    public function getCoins200(): int { return $this->coins200; }
    public function setCoins200(int $coins200): self { $this->coins200 = $coins200; return $this; }

    // Getters & Setters pour les billets
    public function getBills005(): int { return $this->bills005; }
    public function setBills005(int $bills005): self { $this->bills005 = $bills005; return $this; }

    public function getBills010(): int { return $this->bills010; }
    public function setBills010(int $bills010): self { $this->bills010 = $bills010; return $this; }

    public function getBills020(): int { return $this->bills020; }
    public function setBills020(int $bills020): self { $this->bills020 = $bills020; return $this; }

    public function getBills050(): int { return $this->bills050; }
    public function setBills050(int $bills050): self { $this->bills050 = $bills050; return $this; }

    public function getBills100(): int { return $this->bills100; }
    public function setBills100(int $bills100): self { $this->bills100 = $bills100; return $this; }

    public function getBills200(): int { return $this->bills200; }
    public function setBills200(int $bills200): self { $this->bills200 = $bills200; return $this; }

    public function getBills500(): int { return $this->bills500; }
    public function setBills500(int $bills500): self { $this->bills500 = $bills500; return $this; }

    public function getPdfPath(): ?string
    {
        return $this->pdfPath;
    }

    public function setPdfPath(?string $pdfPath): self
    {
        $this->pdfPath = $pdfPath;
        return $this;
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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
