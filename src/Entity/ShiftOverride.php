<?php

namespace App\Entity;

use App\Repository\ShiftOverrideRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShiftOverrideRepository::class)]
#[ORM\Table(name: 'shift_override', uniqueConstraints: [
    new ORM\UniqueConstraint(name: 'uniq_date_shift', columns: ['date', 'shift'])
])]
class ShiftOverride
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Date (jour) concernée
    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $date;

    #[ORM\Column(length: 10)]
    private string $shift = Tasks::SHIFT_DAY;

    // Décalage en heures (ex: 1,2,3)
    #[ORM\Column]
    private int $delayHours = 0;

    public function getId(): ?int { return $this->id; }
    public function getDate(): \DateTimeImmutable { return $this->date; }
    public function setDate(\DateTimeImmutable $d): self { $this->date = $d; return $this; }

    public function getShift(): string { return $this->shift; }
    public function setShift(string $s): self { $this->shift = $s; return $this; }

    public function getDelayHours(): int { return $this->delayHours; }
    public function setDelayHours(int $h): self { $this->delayHours = $h; return $this; }
}
