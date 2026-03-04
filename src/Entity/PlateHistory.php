<?php

namespace App\Entity;

use App\Repository\PlateHistoryRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlateHistoryRepository::class)]
#[ORM\Table(name: 'plate_history')]
class PlateHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $plate;

    #[ORM\Column]
    private int $usageCount = 1;

    #[ORM\Column]
    private \DateTimeImmutable $lastUsedAt;

    public function __construct(string $plate)
    {
        $this->plate = mb_strtoupper(trim($plate));
        $this->lastUsedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlate(): string
    {
        return $this->plate;
    }

    public function getUsageCount(): int
    {
        return $this->usageCount;
    }

    public function incrementUsage(): self
    {
        $this->usageCount++;
        $this->lastUsedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getLastUsedAt(): \DateTimeImmutable
    {
        return $this->lastUsedAt;
    }
}
