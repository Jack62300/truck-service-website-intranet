<?php

namespace App\Entity;

use App\Repository\WorkShiftConfigRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkShiftConfigRepository::class)]
#[ORM\Table(name: 'work_shift_config')]
class WorkShiftConfig
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // HH:MM
    #[ORM\Column(length: 5)]
    private string $dayStart = '05:00';

    #[ORM\Column(length: 5)]
    private string $nightStart = '17:00';

    #[ORM\Column(length: 64)]
    private string $timezone = 'Europe/Paris';

    #[ORM\Column]
    private int $earlyStartMinutes = 60; // 1h avant

    #[ORM\Column]
    private int $lateStartMinutes = 30;  // 30 min après

    public function getId(): ?int { return $this->id; }

    public function getDayStart(): string { return $this->dayStart; }
    public function setDayStart(string $v): self { $this->dayStart = $v; return $this; }

    public function getNightStart(): string { return $this->nightStart; }
    public function setNightStart(string $v): self { $this->nightStart = $v; return $this; }

    public function getTimezone(): string { return $this->timezone; }
    public function setTimezone(string $v): self { $this->timezone = $v; return $this; }

    public function getEarlyStartMinutes(): int { return $this->earlyStartMinutes; }
    public function setEarlyStartMinutes(int $v): self { $this->earlyStartMinutes = max(0, $v); return $this; }

    public function getLateStartMinutes(): int { return $this->lateStartMinutes; }
    public function setLateStartMinutes(int $v): self { $this->lateStartMinutes = max(0, $v); return $this; }
}
