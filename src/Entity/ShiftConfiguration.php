<?php

namespace App\Entity;

use App\Repository\ShiftConfigurationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShiftConfigurationRepository::class)]
#[ORM\Table(name: 'shift_configuration')]
class ShiftConfiguration
{
    public const SHIFT_DAY = 'jour';
    public const SHIFT_NIGHT = 'nuit';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private ?string $shiftType = null;

    #[ORM\Column(length: 100)]
    private ?string $label = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $startTime = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $endTime = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updatedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $updatedBy = null;

    public function __construct()
    {
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShiftType(): ?string
    {
        return $this->shiftType;
    }

    public function setShiftType(string $shiftType): static
    {
        $this->shiftType = $shiftType;
        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    public function getStartTime(): ?\DateTimeInterface
    {
        return $this->startTime;
    }

    public function setStartTime(\DateTimeInterface $startTime): static
    {
        $this->startTime = $startTime;
        return $this;
    }

    public function getEndTime(): ?\DateTimeInterface
    {
        return $this->endTime;
    }

    public function setEndTime(\DateTimeInterface $endTime): static
    {
        $this->endTime = $endTime;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?User $updatedBy): static
    {
        $this->updatedBy = $updatedBy;
        return $this;
    }

    public function getStartTimeFormatted(): string
    {
        return $this->startTime?->format('H:i') ?? '';
    }

    public function getEndTimeFormatted(): string
    {
        return $this->endTime?->format('H:i') ?? '';
    }

    public function getIcon(): string
    {
        return $this->shiftType === self::SHIFT_DAY ? 'sun' : 'moon';
    }

    public function getColorClass(): string
    {
        return $this->shiftType === self::SHIFT_DAY ? 'warning' : 'primary';
    }

    /**
     * Vérifie si une heure donnée est dans ce poste
     */
    public function isTimeInShift(\DateTimeInterface $time): bool
    {
        $checkTime = $time->format('H:i');
        $start = $this->startTime->format('H:i');
        $end = $this->endTime->format('H:i');

        // Si le poste traverse minuit (ex: 17:00 - 05:00)
        if ($start > $end) {
            return $checkTime >= $start || $checkTime < $end;
        }

        return $checkTime >= $start && $checkTime < $end;
    }
}
