<?php

namespace App\Entity;

use App\Repository\TruckBlockageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TruckBlockageRepository::class)]
#[ORM\Table(name: 'truck_blockages')]
#[ORM\Index(columns: ['truck_plate'], name: 'idx_truck_blockage_plate')]
#[ORM\Index(columns: ['is_closed'], name: 'idx_truck_blockage_closed')]
class TruckBlockage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Plaque du camion
     */
    #[ORM\Column(length: 20)]
    private string $truckPlate;

    /**
     * Type de blocage
     */
    #[ORM\ManyToOne(targetEntity: BlockageType::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?BlockageType $blockageType = null;

    /**
     * Raison du blocage
     */
    #[ORM\Column(type: Types::TEXT)]
    private string $reason;

    /**
     * Blocage clôturé (soft delete pour les utilisateurs)
     */
    #[ORM\Column]
    private bool $isClosed = false;

    /**
     * Date de clôture
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    /**
     * Utilisateur ayant clôturé le blocage
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $closedBy = null;

    /**
     * Utilisateur ayant créé le blocage
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Clôture le blocage
     */
    public function close(User $user): void
    {
        $this->isClosed = true;
        $this->closedAt = new \DateTimeImmutable();
        $this->closedBy = $user;
    }

    // GETTERS & SETTERS

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTruckPlate(): string
    {
        return $this->truckPlate;
    }

    public function setTruckPlate(string $truckPlate): self
    {
        $this->truckPlate = $truckPlate;
        return $this;
    }

    public function getBlockageType(): ?BlockageType
    {
        return $this->blockageType;
    }

    public function setBlockageType(?BlockageType $blockageType): self
    {
        $this->blockageType = $blockageType;
        return $this;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function setReason(string $reason): self
    {
        $this->reason = $reason;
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