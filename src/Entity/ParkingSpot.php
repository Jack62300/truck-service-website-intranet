<?php

namespace App\Entity;

use App\Repository\ParkingSpotRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParkingSpotRepository::class)]
class ParkingSpot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 2)]
    private string $parking;

    #[ORM\Column]
    private int $number;

    #[ORM\Column(nullable: true)]
    private ?string $plate = null;

    #[ORM\Column(nullable: true)]
    private ?string $company = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isFrigo = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $isCalle = false;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getParking(): string { return $this->parking; }
    public function setParking(string $parking): self
    {
        $this->parking = $parking;
        return $this;
    }

    public function getNumber(): int { return $this->number; }
    public function setNumber(int $number): self
    {
        $this->number = $number;
        return $this;
    }

    public function getPlate(): ?string { return $this->plate; }
    public function setPlate(?string $plate): self
    {
        $this->plate = $plate !== null ? trim($plate) : null;
        return $this;
    }

    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $company): self
    {
        $this->company = $company !== null ? trim($company) : null;
        return $this;
    }

    public function isCalle(): bool { return $this->isCalle; }
    public function setIsCalle(bool $isCalle): self
    {
        $this->isCalle = $isCalle;
        return $this;
    }

    public function isFrigo(): bool { return $this->isFrigo; }
    public function setIsFrigo(bool $isFrigo): self
    {
        // Sécurité métier : aucun frigo en P1
        $this->isFrigo = ($this->parking === 'P2') ? $isFrigo : false;
        return $this;
    }

    public function isOccupied(): bool
    {
        return $this->plate !== null && trim($this->plate) !== '';
    }

    public function isRealFrigo(): bool
    {
        return $this->parking === 'P2' && $this->isFrigo === true;
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTime();
    }
}
