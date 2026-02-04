<?php

namespace App\Entity;

use App\Repository\ChockLoanRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Historique des prêts de calles de bois
 */
#[ORM\Entity(repositoryClass: ChockLoanRepository::class)]
#[ORM\Table(name: 'chock_loan', indexes: [
    new ORM\Index(columns: ['status'], name: 'idx_chock_loan_status'),
    new ORM\Index(columns: ['loaned_at'], name: 'idx_chock_loan_loaned_at'),
    new ORM\Index(columns: ['plate'], name: 'idx_chock_loan_plate'),
])]
class ChockLoan
{
    public const STATUS_LOANED = 'loaned';
    public const STATUS_RETURNED = 'returned';

    public const QUANTITY_PER_SPOT = 2; // 2 calles par emplacement

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Consommable "Calles de bois" associé
     */
    #[ORM\ManyToOne(targetEntity: Consumable::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Consumable $consumable = null;

    /**
     * Plaque d'immatriculation du camion
     */
    #[ORM\Column(length: 50)]
    private string $plate = '';

    /**
     * Zone de parking (p1, p2, frigo, extra)
     */
    #[ORM\Column(length: 20)]
    private string $parkingArea = '';

    /**
     * Identifiant de l'emplacement
     */
    #[ORM\Column(length: 50)]
    private string $spotId = '';

    /**
     * Quantité de calles prêtées (toujours 2)
     */
    #[ORM\Column]
    private int $quantity = self::QUANTITY_PER_SPOT;

    /**
     * Statut : loaned ou returned
     */
    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_LOANED;

    /**
     * Date/heure du prêt
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $loanedAt;

    /**
     * Agent ayant effectué le prêt
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $loanedBy = null;

    /**
     * Date/heure de la restitution (null si pas encore rendu)
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $returnedAt = null;

    /**
     * Agent ayant effectué la restitution
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    private ?User $returnedBy = null;

    /**
     * Note optionnelle
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $note = null;

    public function __construct()
    {
        $this->loanedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getConsumable(): ?Consumable
    {
        return $this->consumable;
    }

    public function setConsumable(?Consumable $consumable): static
    {
        $this->consumable = $consumable;
        return $this;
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

    public function getParkingArea(): string
    {
        return $this->parkingArea;
    }

    public function setParkingArea(string $parkingArea): static
    {
        $this->parkingArea = $parkingArea;
        return $this;
    }

    public function getSpotId(): string
    {
        return $this->spotId;
    }

    public function setSpotId(string $spotId): static
    {
        $this->spotId = $spotId;
        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;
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

    public function isLoaned(): bool
    {
        return $this->status === self::STATUS_LOANED;
    }

    public function isReturned(): bool
    {
        return $this->status === self::STATUS_RETURNED;
    }

    public function getLoanedAt(): \DateTimeImmutable
    {
        return $this->loanedAt;
    }

    public function setLoanedAt(\DateTimeImmutable $loanedAt): static
    {
        $this->loanedAt = $loanedAt;
        return $this;
    }

    public function getLoanedBy(): ?User
    {
        return $this->loanedBy;
    }

    public function setLoanedBy(?User $loanedBy): static
    {
        $this->loanedBy = $loanedBy;
        return $this;
    }

    public function getReturnedAt(): ?\DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function setReturnedAt(?\DateTimeImmutable $returnedAt): static
    {
        $this->returnedAt = $returnedAt;
        return $this;
    }

    public function getReturnedBy(): ?User
    {
        return $this->returnedBy;
    }

    public function setReturnedBy(?User $returnedBy): static
    {
        $this->returnedBy = $returnedBy;
        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;
        return $this;
    }

    /**
     * Retourne la durée du prêt en heures
     */
    public function getLoanDurationHours(): ?float
    {
        $endDate = $this->returnedAt ?? new \DateTimeImmutable();
        $diff = $endDate->getTimestamp() - $this->loanedAt->getTimestamp();
        return round($diff / 3600, 1);
    }

    /**
     * Retourne le libellé de l'emplacement (ex: "P1 - Place 12")
     */
    public function getSpotLabel(): string
    {
        $areaLabels = [
            'p1' => 'P1',
            'p2' => 'P2',
            'frigo' => 'Frigo',
            'extra' => 'Extra',
        ];
        $area = $areaLabels[$this->parkingArea] ?? strtoupper($this->parkingArea);
        return sprintf('%s - Place %s', $area, $this->spotId);
    }

    /**
     * Marque le prêt comme retourné
     */
    public function markAsReturned(User $returnedBy): static
    {
        $this->status = self::STATUS_RETURNED;
        $this->returnedAt = new \DateTimeImmutable();
        $this->returnedBy = $returnedBy;
        return $this;
    }
}
