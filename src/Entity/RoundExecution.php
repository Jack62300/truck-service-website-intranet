<?php

namespace App\Entity;

use App\Repository\RoundExecutionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RoundExecutionRepository::class)]
#[ORM\Table(name: 'round_execution')]
#[ORM\Index(columns: ['status'], name: 'idx_round_execution_status')]
#[ORM\Index(columns: ['agent_id'], name: 'idx_round_execution_agent')]
#[ORM\Index(columns: ['started_at'], name: 'idx_round_execution_started')]
#[ORM\Index(columns: ['route_id'], name: 'idx_round_execution_route')]
#[ORM\Index(columns: ['scheduled_round_id'], name: 'idx_round_execution_scheduled')]
class RoundExecution
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ABANDONED = 'abandoned';

    public const STATUSES = [
        self::STATUS_IN_PROGRESS => 'En cours',
        self::STATUS_COMPLETED => 'Terminée',
        self::STATUS_ABANDONED => 'Abandonnée',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ScheduledRound::class, inversedBy: 'executions')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?ScheduledRound $scheduledRound = null;

    #[ORM\ManyToOne(targetEntity: PatrolRoute::class, inversedBy: 'executions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    #[Assert\NotNull(message: 'Le parcours est obligatoire')]
    private ?PatrolRoute $route = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    #[Assert\NotNull(message: 'L\'agent est obligatoire')]
    private ?User $agent = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Le statut est obligatoire')]
    #[Assert\Choice(choices: [self::STATUS_IN_PROGRESS, self::STATUS_COMPLETED, self::STATUS_ABANDONED], message: 'Statut invalide')]
    private ?string $status = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $startedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $signatureData = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoFilename = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\OneToMany(targetEntity: CheckpointScan::class, mappedBy: 'roundExecution', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['scannedAt' => 'ASC'])]
    private Collection $scans;

    public function __construct()
    {
        $this->scans = new ArrayCollection();
        $this->startedAt = new \DateTimeImmutable();
        $this->status = self::STATUS_IN_PROGRESS;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getScheduledRound(): ?ScheduledRound
    {
        return $this->scheduledRound;
    }

    public function setScheduledRound(?ScheduledRound $scheduledRound): static
    {
        $this->scheduledRound = $scheduledRound;

        return $this;
    }

    public function getRoute(): ?PatrolRoute
    {
        return $this->route;
    }

    public function setRoute(?PatrolRoute $route): static
    {
        $this->route = $route;

        return $this;
    }

    public function getAgent(): ?User
    {
        return $this->agent;
    }

    public function setAgent(?User $agent): static
    {
        $this->agent = $agent;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function setStartedAt(\DateTimeImmutable $startedAt): static
    {
        $this->startedAt = $startedAt;

        return $this;
    }

    public function getCompletedAt(): ?\DateTimeImmutable
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeImmutable $completedAt): static
    {
        $this->completedAt = $completedAt;

        return $this;
    }

    public function getSignatureData(): ?string
    {
        return $this->signatureData;
    }

    public function setSignatureData(?string $signatureData): static
    {
        $this->signatureData = $signatureData;

        return $this;
    }

    public function getPhotoFilename(): ?string
    {
        return $this->photoFilename;
    }

    public function setPhotoFilename(?string $photoFilename): static
    {
        $this->photoFilename = $photoFilename;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * @return Collection<int, CheckpointScan>
     */
    public function getScans(): Collection
    {
        return $this->scans;
    }

    public function addScan(CheckpointScan $scan): static
    {
        if (!$this->scans->contains($scan)) {
            $this->scans->add($scan);
            $scan->setRoundExecution($this);
        }

        return $this;
    }

    public function removeScan(CheckpointScan $scan): static
    {
        if ($this->scans->removeElement($scan)) {
            if ($scan->getRoundExecution() === $this) {
                $scan->setRoundExecution(null);
            }
        }

        return $this;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isAbandoned(): bool
    {
        return $this->status === self::STATUS_ABANDONED;
    }

    public function getAgentFullName(): string
    {
        return $this->agent ? $this->agent->getPrenom() . ' ' . $this->agent->getNom() : 'N/A';
    }

    public function getDurationMinutes(): ?int
    {
        if (!$this->completedAt) {
            return null;
        }

        return (int) (($this->completedAt->getTimestamp() - $this->startedAt->getTimestamp()) / 60);
    }

    public function getScannedCheckpointCount(): int
    {
        return $this->scans->filter(fn(CheckpointScan $scan) => $scan->isValid())->count();
    }

    public function getTotalCheckpointCount(): int
    {
        return $this->route ? $this->route->getCheckpointCount() : 0;
    }

    public function getCompletionPercentage(): int
    {
        $total = $this->getTotalCheckpointCount();
        if ($total === 0) {
            return 0;
        }

        return (int) (($this->getScannedCheckpointCount() / $total) * 100);
    }
}
