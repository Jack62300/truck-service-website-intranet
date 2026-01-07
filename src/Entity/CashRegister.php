<?php

namespace App\Entity;

use App\Repository\CashRegisterRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Comptage de caisse quotidien
 */
#[ORM\Entity(repositoryClass: CashRegisterRepository::class)]
#[ORM\Table(name: 'cash_registers')]
#[ORM\Index(columns: ['date'], name: 'idx_cash_register_date')]
class CashRegister
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Date du comptage
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, unique: true)]
    private \DateTimeImmutable $date;

    // ========================================
    // COMPTAGE PIÈCES
    // ========================================

    #[ORM\Column]
    private int $coins001 = 0; // 0.01€

    #[ORM\Column]
    private int $coins002 = 0; // 0.02€

    #[ORM\Column]
    private int $coins005 = 0; // 0.05€

    #[ORM\Column]
    private int $coins010 = 0; // 0.10€

    #[ORM\Column]
    private int $coins020 = 0; // 0.20€

    #[ORM\Column]
    private int $coins050 = 0; // 0.50€

    #[ORM\Column]
    private int $coins100 = 0; // 1.00€

    #[ORM\Column]
    private int $coins200 = 0; // 2.00€

    // ========================================
    // COMPTAGE BILLETS
    // ========================================

    #[ORM\Column]
    private int $bills005 = 0; // 5€

    #[ORM\Column]
    private int $bills010 = 0; // 10€

    #[ORM\Column]
    private int $bills020 = 0; // 20€

    #[ORM\Column]
    private int $bills050 = 0; // 50€

    #[ORM\Column]
    private int $bills100 = 0; // 100€

    #[ORM\Column]
    private int $bills200 = 0; // 200€

    #[ORM\Column]
    private int $bills500 = 0; // 500€

    // ========================================
    // TOTAUX
    // ========================================

    /**
     * Total physique comptabilisé dans la caisse
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalCash = '0.00';

    /**
     * Total théorique selon le cahier de comptabilité
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalBook = '0.00';

    /**
     * Écart entre caisse et cahier (totalCash - totalBook)
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $difference = '0.00';

    // ========================================
    // MÉTADONNÉES
    // ========================================

    /**
     * Agent ayant effectué le comptage
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $countedBy;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Notes optionnelles (justification d'écart, etc.)
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->date = new \DateTimeImmutable();
    }

    // ========================================
    // CALCULS AUTOMATIQUES
    // ========================================

    /**
     * Calcule le total de la caisse physique
     */
    public function calculateTotalCash(): void
    {
        $total = 0.0;

        // Pièces
        $total += $this->coins001 * 0.01;
        $total += $this->coins002 * 0.02;
        $total += $this->coins005 * 0.05;
        $total += $this->coins010 * 0.10;
        $total += $this->coins020 * 0.20;
        $total += $this->coins050 * 0.50;
        $total += $this->coins100 * 1.00;
        $total += $this->coins200 * 2.00;

        // Billets
        $total += $this->bills005 * 5;
        $total += $this->bills010 * 10;
        $total += $this->bills020 * 20;
        $total += $this->bills050 * 50;
        $total += $this->bills100 * 100;
        $total += $this->bills200 * 200;
        $total += $this->bills500 * 500;

        $this->totalCash = number_format($total, 2, '.', '');
        $this->calculateDifference();
    }

    /**
     * Calcule l'écart caisse/cahier
     */
    public function calculateDifference(): void
    {
        $diff = (float)$this->totalCash - (float)$this->totalBook;
        $this->difference = number_format($diff, 2, '.', '');
    }

    // ========================================
    // GETTERS & SETTERS
    // ========================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDate(): \DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(\DateTimeImmutable $date): self
    {
        $this->date = $date;
        return $this;
    }

    // Pièces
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

    // Billets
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

    // Totaux
    public function getTotalCash(): string { return $this->totalCash; }
    public function setTotalCash(string $totalCash): self {
        $this->totalCash = $totalCash;
        $this->calculateDifference();
        return $this;
    }

    public function getTotalBook(): string { return $this->totalBook; }
    public function setTotalBook(string $totalBook): self {
        $this->totalBook = $totalBook;
        $this->calculateDifference();
        return $this;
    }

    public function getDifference(): string { return $this->difference; }

    public function getCountedBy(): User { return $this->countedBy; }
    public function setCountedBy(User $countedBy): self { $this->countedBy = $countedBy; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { $this->notes = $notes; return $this; }

    /**
     * Helper: vérifie si la caisse est équilibrée (écart = 0)
     */
    public function isBalanced(): bool
    {
        return abs((float)$this->difference) < 0.01;
    }

    /**
     * Helper: retourne la couleur de l'écart (rouge/vert/orange)
     */
    public function getDifferenceColor(): string
    {
        $diff = (float)$this->difference;
        if (abs($diff) < 0.01) {
            return 'success'; // Vert
        }
        return $diff > 0 ? 'warning' : 'danger'; // Jaune si excédent, rouge si manquant
    }
}
