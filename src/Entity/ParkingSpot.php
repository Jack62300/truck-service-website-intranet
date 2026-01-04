<?php

namespace App\Entity;

use App\Repository\ParkingSpotRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParkingSpotRepository::class)]
#[ORM\Table(name: 'parking_spot')]
#[ORM\UniqueConstraint(name: 'uniq_parking_number', columns: ['parking', 'number'])]
class ParkingSpot
{
    public const P1 = 'P1';
    public const P2 = 'P2';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    // 'P1' ou 'P2'
    #[ORM\Column(type: 'string', length: 2)]
    private string $parking = self::P1;

    // Numéro d'emplacement (1..)
    #[ORM\Column(type: 'integer')]
    private int $number = 1;

    // Place frigo (principalement P2)
    #[ORM\Column(type: 'boolean')]
    private bool $isFrigo = false;

    // Place frigo (principalement P2)
    #[ORM\Column(type: 'boolean')]
    private bool $isCalle = false;

    // Plaque actuellement sur la place (nullable)
    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $plate = null;

    // Compagnie associée au camion (nullable) ; si vide => "Autre" côté dashboard
    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    private ?string $company = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getParking(): string { return $this->parking; }
    public function setParking(string $parking): self { $this->parking = $parking; return $this; }

    public function getNumber(): int { return $this->number; }
    public function setNumber(int $number): self { $this->number = $number; return $this; }

    public function isFrigo(): bool { return $this->isFrigo; }
    public function setIsFrigo(bool $isFrigo): self { $this->isFrigo = $isFrigo; return $this; }
    public function isCalle(): bool { return $this->isFrigo; }
    public function setIsCalle(bool $isFrigo): self { $this->isFrigo = $isFrigo; return $this; }

    public function getPlate(): ?string { return $this->plate; }
    public function setPlate(?string $plate): self
    {
        $this->plate = $plate ? strtoupper(trim($plate)) : null;
        return $this;
    }

    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $company): self
    {
        $company = $company !== null ? trim($company) : null;
        $this->company = $company === '' ? null : $company;
        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $dt): self { $this->updatedAt = $dt; return $this; }

    public function isOccupied(): bool
    {
        return $this->plate !== null && trim($this->plate) !== '';
    }
}
