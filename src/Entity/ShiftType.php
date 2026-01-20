<?php

namespace App\Entity;

use App\Repository\ShiftTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShiftTypeRepository::class)]
class ShiftType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $startTime = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    private ?\DateTimeInterface $endTime = null;

    #[ORM\Column(length: 7)]
    private ?string $color = null;

    #[ORM\Column]
    private ?bool $isActive = true;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * Collection for future use - no direct mapping to PlanningShift currently
     * @var Collection<int, PlanningShift>
     */
    private Collection $planningShifts;

    public function __construct()
    {
        $this->planningShifts = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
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

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(string $color): static
    {
        $this->color = $color;
        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * @return Collection<int, PlanningShift>
     */
    public function getPlanningShifts(): Collection
    {
        return $this->planningShifts;
    }

    public function addPlanningShift(PlanningShift $planningShift): static
    {
        if (!$this->planningShifts->contains($planningShift)) {
            $this->planningShifts->add($planningShift);
            $planningShift->setShiftType($this);
        }

        return $this;
    }

    public function removePlanningShift(PlanningShift $planningShift): static
    {
        if ($this->planningShifts->removeElement($planningShift)) {
            if ($planningShift->getShiftType() === $this) {
                $planningShift->setShiftType(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->name . ' (' . $this->startTime->format('H:i') . ' - ' . $this->endTime->format('H:i') . ')';
    }

    /**
     * Calcule la durée du poste en heures
     */
    public function getDurationInHours(): float
    {
        $start = $this->startTime;
        $end = $this->endTime;

        // Si le poste traverse minuit (ex: 17h-5h)
        if ($end < $start) {
            $endNextDay = clone $end;
            $endNextDay->modify('+1 day');
            $diff = $start->diff($endNextDay);
        } else {
            $diff = $start->diff($end);
        }

        return $diff->h + ($diff->i / 60);
    }
}
