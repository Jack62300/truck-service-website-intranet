<?php

namespace App\Entity;

use App\Repository\CashInitializationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Initialisation de la caisse
 * Enregistre le solde de départ de la caisse (argent liquide initial)
 */
#[ORM\Entity(repositoryClass: CashInitializationRepository::class)]
#[ORM\Table(name: 'cash_initialization')]
class CashInitialization
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Date d'initialisation
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE, unique: true)]
    private \DateTimeImmutable $initDate;

    /**
     * Comptage des pièces et billets
     */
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
     * Montant total en espèces calculé
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $totalCash = '0.00';

    /**
     * Montant initial du cahier comptable
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $bookAmount = '0.00';

    /**
     * Description/notes
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    /**
     * Utilisateur ayant effectué l'initialisation
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    /**
     * Date de création de l'enregistrement
     */
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // Getters & Setters

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getInitDate(): \DateTimeImmutable
    {
        return $this->initDate;
    }

    public function setInitDate(\DateTimeImmutable $initDate): self
    {
        $this->initDate = $initDate;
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

    public function getTotalCash(): string
    {
        return $this->totalCash;
    }

    public function setTotalCash(string $totalCash): self
    {
        $this->totalCash = $totalCash;
        return $this;
    }

    public function getBookAmount(): string
    {
        return $this->bookAmount;
    }

    public function setBookAmount(string $bookAmount): self
    {
        $this->bookAmount = $bookAmount;
        return $this;
    }

    /**
     * Calcule le total en espèces à partir du comptage
     */
    public function calculateTotalCash(): void
    {
        $total = 0;
        $total += $this->coins001 * 0.01;
        $total += $this->coins002 * 0.02;
        $total += $this->coins005 * 0.05;
        $total += $this->coins010 * 0.10;
        $total += $this->coins020 * 0.20;
        $total += $this->coins050 * 0.50;
        $total += $this->coins100 * 1.00;
        $total += $this->coins200 * 2.00;
        $total += $this->bills005 * 5;
        $total += $this->bills010 * 10;
        $total += $this->bills020 * 20;
        $total += $this->bills050 * 50;
        $total += $this->bills100 * 100;
        $total += $this->bills200 * 200;
        $total += $this->bills500 * 500;

        $this->totalCash = number_format($total, 2, '.', '');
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
}
