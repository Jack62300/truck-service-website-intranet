<?php

namespace App\Entity;

use App\Repository\TasksRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TasksRepository::class)]
#[ORM\Table(name: 'task')]
class Tasks
{
    public const SHIFT_DAY = 'DAY';
    public const SHIFT_NIGHT = 'NIGHT';

    public const TECH_A_FAIRE  = 'A_FAIRE';
    public const TECH_EN_COURS = 'EN_COURS';
    public const TECH_TERMINEE = 'TERMINEE';
    public const TECH_NON_FAIT = 'NON_FAIT';

    // Pointage (affiché côté client + modifiable admin ailleurs)
    public const POINTAGE_NONE        = 'NONE';
    public const POINTAGE_IN_PROGRESS = 'IN_PROGRESS';
    public const POINTAGE_TO_CONTROL  = 'TO_CONTROL';
    public const POINTAGE_OK          = 'OK';
    public const POINTAGE_KO          = 'KO';
    public const POINTAGE_NOT_DONE    = 'NOT_DONE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $title = '';

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $scheduledAt;

    /**
     * Legacy : peut rester NULL avec le mode “tableau courant”.
     */
    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $runDate = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $endedAt = null;

    #[ORM\Column(length: 180)]
    private string $agent1 = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $agent2 = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $agent3 = null;

    #[ORM\Column(length: 10)]
    private string $shift = self::SHIFT_DAY;

    #[ORM\Column(length: 50)]
    private string $technicalSummary = self::TECH_A_FAIRE;

    #[ORM\Column(type: 'boolean')]
    private bool $locked = false;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $startReason = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\ManyToOne(targetEntity: TaskTemplate::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?TaskTemplate $template = null;

    #[ORM\Column(length: 20)]
    private string $pointageStatus = self::POINTAGE_NONE;

    #[ORM\ManyToOne(targetEntity: TaskBoard::class, inversedBy: 'tasks')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?TaskBoard $board = null;

    /* ===================== MÉTIER ===================== */

    public function markStarted(string $agent, ?string $reason = null): void
    {
        $this->technicalSummary = self::TECH_EN_COURS;
        $this->agent1 = $agent;
        $this->startReason = $reason;

        // On stocke en timezone locale (tu peux adapter si tu stockes en UTC volontairement)
        $this->startedAt = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));

        if ($this->hasPointage()) {
            $this->pointageStatus = self::POINTAGE_IN_PROGRESS;
        }
    }

    public function markFinished(): void
    {
        $this->technicalSummary = self::TECH_TERMINEE;
        $this->endedAt = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $this->locked = true;

        if ($this->hasPointage()) {
            $this->pointageStatus = self::POINTAGE_TO_CONTROL;
        }
    }

    public function markNotDone(): void
    {
        $this->technicalSummary = self::TECH_NON_FAIT;
        $this->locked = true;

        if ($this->hasPointage()) {
            $this->pointageStatus = self::POINTAGE_NOT_DONE;
        }
    }

    public function hasPointage(): bool
    {
        return $this->template?->hasPointage() ?? false;
    }

    public function canBeClosed(): bool
    {
        if (!$this->hasPointage()) {
            return true;
        }

        return in_array($this->pointageStatus, [self::POINTAGE_OK, self::POINTAGE_KO], true);
    }

    /* ===================== GETTERS / SETTERS ===================== */

    public function getId(): ?int { return $this->id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }

    public function getScheduledAt(): \DateTimeImmutable { return $this->scheduledAt; }
    public function setScheduledAt(\DateTimeImmutable $dt): self { $this->scheduledAt = $dt; return $this; }

    public function getRunDate(): ?\DateTimeImmutable { return $this->runDate; }
    public function setRunDate(?\DateTimeImmutable $runDate): self { $this->runDate = $runDate; return $this; }

    public function getStartedAt(): ?\DateTimeImmutable { return $this->startedAt; }
    public function setStartedAt(?\DateTimeImmutable $dt): self { $this->startedAt = $dt; return $this; }

    public function getEndedAt(): ?\DateTimeImmutable { return $this->endedAt; }
    public function setEndedAt(?\DateTimeImmutable $dt): self { $this->endedAt = $dt; return $this; }

    public function getAgent1(): string { return $this->agent1; }
    public function setAgent1(string $a): self { $this->agent1 = $a; return $this; }

    public function getAgent2(): ?string { return $this->agent2; }
    public function setAgent2(?string $a): self { $this->agent2 = $a; return $this; }

    public function getAgent3(): ?string { return $this->agent3; }
    public function setAgent3(?string $a): self { $this->agent3 = $a; return $this; }

    public function getShift(): string { return $this->shift; }
    public function setShift(string $s): self { $this->shift = $s; return $this; }

    public function getTechnicalSummary(): string { return $this->technicalSummary; }
    public function setTechnicalSummary(string $s): self { $this->technicalSummary = $s; return $this; }

    public function isLocked(): bool { return $this->locked; }
    public function setLocked(bool $v): self { $this->locked = $v; return $this; }

    public function getStartReason(): ?string { return $this->startReason; }
    public function setStartReason(?string $r): self { $this->startReason = $r; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $n): self { $this->notes = $n; return $this; }

    public function getTemplate(): ?TaskTemplate { return $this->template; }
    public function setTemplate(?TaskTemplate $template): self { $this->template = $template; return $this; }

    public function getPointageStatus(): string { return $this->pointageStatus; }
    public function setPointageStatus(string $status): self { $this->pointageStatus = $status; return $this; }

    public function getBoard(): ?TaskBoard { return $this->board; }
    public function setBoard(?TaskBoard $board): self { $this->board = $board; return $this; }
}
