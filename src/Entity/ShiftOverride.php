<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'shift_override')]
#[ORM\UniqueConstraint(
    name: 'uniq_shift_override_date_shift',
    columns: ['override_date', 'shift']
)]
class ShiftOverride
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'override_date', type: 'date_immutable')]
    private \DateTimeImmutable $overrideDate;

    #[ORM\Column(length: 10)]
    private string $shift;

    #[ORM\Column(type: 'boolean')]
    private bool $enabled = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOverrideDate(): \DateTimeImmutable
    {
        return $this->overrideDate;
    }

    public function setOverrideDate(\DateTimeImmutable $date): self
    {
        $this->overrideDate = $date;
        return $this;
    }

    public function getShift(): string
    {
        return $this->shift;
    }

    public function setShift(string $shift): self
    {
        $this->shift = $shift;
        return $this;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;
        return $this;
    }
}
