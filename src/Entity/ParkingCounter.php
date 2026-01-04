<?php

namespace App\Entity;

use App\Repository\ParkingCounterRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParkingCounterRepository::class)]
#[ORM\Table(name: 'parking_counter')]
class ParkingCounter
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 32)]
    private string $keyName;

    #[ORM\Column(type: 'integer')]
    private int $value = 0;

    public function __construct(string $keyName, int $value = 0)
    {
        $this->keyName = $keyName;
        $this->value = $value;
    }

    public function getKeyName(): string { return $this->keyName; }

    public function getValue(): int { return $this->value; }
    public function setValue(int $value): self { $this->value = max(0, $value); return $this; }

    public function inc(): void { $this->value++; }
    public function dec(): void { $this->value = max(0, $this->value - 1); }
}
