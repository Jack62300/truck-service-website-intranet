<?php

namespace App\Entity;

use App\Repository\TaskRunRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TaskRunRepository::class)]
#[ORM\Table(name: 'task_run')]
#[ORM\Index(columns: ['business_date', 'shift'], name: 'idx_task_run_business_shift')]
class TaskRun
{
    public const TECH_A_FAIRE = 'A_FAIRE';
    public const TECH_EN_COURS = 'EN_COURS';
    public const TECH_FAIT = 'FAIT';
    public const TECH_NON_FAIT = 'NON_FAIT';
    public const TECH_EN_COURS_DE_CONTROLE = 'EN_COURS_DE_CONTROLE';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: TaskTemplate::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TaskTemplate $template;

    // Jour “métier” (clé d’historique)
    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $businessDate;

    #[ORM\Column(length: 10)]
    private string $shift; // DAY / NIGHT (copié du template au moment de la génération)

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $scheduledAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $endedAt = null;

    #[ORM\Column(length: 50)]
    private string $technicalSummary = self::TECH_A_FAIRE;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $controlStatus = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $pointeuseStatus = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $agent1 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $agent2 = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $agent3 = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $startReason = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $locked = false;

    public function getId(): ?int { return $this->id; }

    public function getTemplate(): TaskTemplate { return $this->template; }
    public function setTemplate(TaskTemplate $template): self { $this->template = $template; return $this; }

    public function getBusinessDate(): \DateTimeImmutable { return $this->businessDate; }
    public function setBusinessDate(\DateTimeImmutable $businessDate): self { $this->businessDate = $businessDate; return $this; }

    public function getShift(): string { return $this->shift; }
    public function setShift(string $shift): self { $this->shift = $shift; return $this; }

    public function getScheduledAt(): \DateTimeImmutable { return $this->scheduledAt; }
    public function setScheduledAt(\DateTimeImmutable $scheduledAt): self { $this->scheduledAt = $scheduledAt; return $this; }

    public function getStartedAt(): ?\DateTimeImmutable { return $this->startedAt; }
    public function setStartedAt(?\DateTimeImmutable $startedAt): self { $this->startedAt = $startedAt; return $this; }

    public function getEndedAt(): ?\DateTimeImmutable { return $this->endedAt; }
    public function setEndedAt(?\DateTimeImmutable $endedAt): self { $this->endedAt = $endedAt; return $this; }

    public function getTechnicalSummary(): string { return $this->technicalSummary; }
    public function setTechnicalSummary(string $technicalSummary): self { $this->technicalSummary = $technicalSummary; return $this; }

    public function getControlStatus(): ?string { return $this->controlStatus; }
    public function setControlStatus(?string $controlStatus): self { $this->controlStatus = $controlStatus; return $this; }

    public function getPointeuseStatus(): ?string { return $this->pointeuseStatus; }
    public function setPointeuseStatus(?string $pointeuseStatus): self { $this->pointeuseStatus = $pointeuseStatus; return $this; }

    public function getAgent1(): ?string { return $this->agent1; }
    public function setAgent1(?string $agent1): self { $this->agent1 = $agent1; return $this; }

    public function getAgent2(): ?string { return $this->agent2; }
    public function setAgent2(?string $agent2): self { $this->agent2 = $agent2; return $this; }

    public function getAgent3(): ?string { return $this->agent3; }
    public function setAgent3(?string $agent3): self { $this->agent3 = $agent3; return $this; }

    public function getStartReason(): ?string { return $this->startReason; }
    public function setStartReason(?string $startReason): self { $this->startReason = $startReason; return $this; }

    public function getNotes(): ?string { return $this->notes; }
    public function setNotes(?string $notes): self { $this->notes = $notes; return $this; }

    public function isLocked(): bool { return $this->locked; }
    public function setLocked(bool $locked): self { $this->locked = $locked; return $this; }

    // Helpers métier (équivalent de tes markStarted / markFinished / markNotDone)
    public function markStarted(string $agent, ?string $reason = null, ?\DateTimeImmutable $now = null): void
    {
        $this->agent1 = $this->agent1 ?: $agent;
        $this->startReason = $reason;
        $this->startedAt = $now ?? new \DateTimeImmutable('now');
        $this->technicalSummary = self::TECH_EN_COURS;
    }

    public function markFinished(?\DateTimeImmutable $now = null): void
    {
        $this->endedAt = $now ?? new \DateTimeImmutable('now');
        $this->technicalSummary = self::TECH_FAIT;
        $this->locked = true;
    }

    public function markNotDone(?\DateTimeImmutable $now = null): void
    {
        $this->technicalSummary = self::TECH_NON_FAIT;
        $this->locked = true;
        // Optionnel: endedAt = now pour trace
        $this->endedAt = $now ?? new \DateTimeImmutable('now');
    }
}
