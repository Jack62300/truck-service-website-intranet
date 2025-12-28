<?php

namespace App\Entity;

use App\Repository\TaskTemplateRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TaskTemplateRepository::class)]
#[ORM\Table(name: 'task_template')]
class TaskTemplate
{
    public const SHIFT_DAY = 'DAY';
    public const SHIFT_NIGHT = 'NIGHT';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $title = '';

    #[ORM\Column(length: 10)]
    private string $shift = self::SHIFT_DAY;

    // Heure prévue (sans date)
    #[ORM\Column(type: 'time_immutable')]
    private \DateTimeImmutable $plannedTime;

    #[ORM\Column(options: ['default' => false])]
    private bool $hasPointage = false;

    #[ORM\Column(options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    public function __construct()
    {
        // Important : time-only, éviter toute conversion TZ dans twig (afficher sans timezone)
        $this->plannedTime = new \DateTimeImmutable('05:00:00', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int { return $this->id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }

    public function getShift(): string { return $this->shift; }
    public function setShift(string $shift): self { $this->shift = $shift; return $this; }

    public function getPlannedTime(): \DateTimeImmutable { return $this->plannedTime; }
    public function setPlannedTime(\DateTimeImmutable $plannedTime): self { $this->plannedTime = $plannedTime; return $this; }

    /**
     * ✅ Alias legacy : scheduledTime = plannedTime
     */
    public function getScheduledTime(): \DateTimeImmutable
    {
        return $this->plannedTime;
    }

    public function setScheduledTime(\DateTimeImmutable $time): self
    {
        $this->plannedTime = $time;
        return $this;
    }

    public function isActive(): bool { return $this->active; }
    public function setActive(bool $active): self { $this->active = $active; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { $this->notes = $notes; return $this; }

    public function hasPointage(): bool { return $this->hasPointage; }
    public function setHasPointage(bool $hasPointage): self { $this->hasPointage = $hasPointage; return $this; }
}
