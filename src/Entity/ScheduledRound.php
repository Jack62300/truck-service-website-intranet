<?php

namespace App\Entity;

use App\Repository\ScheduledRoundRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScheduledRoundRepository::class)]
#[ORM\Table(name: 'scheduled_round')]
#[ORM\Index(columns: ['scheduled_time'], name: 'idx_scheduled_round_time')]
#[ORM\Index(columns: ['is_active'], name: 'idx_scheduled_round_active')]
#[ORM\Index(columns: ['route_id'], name: 'idx_scheduled_round_route')]
#[ORM\HasLifecycleCallbacks]
class ScheduledRound
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PatrolRoute::class, inversedBy: 'scheduledRounds')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?PatrolRoute $route = null;

    #[ORM\Column(type: Types::TIME_IMMUTABLE)]
    private ?\DateTimeImmutable $scheduledTime = null;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 60])]
    private int $toleranceMinutes = 60;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $recurringPattern = null;

    #[ORM\ManyToMany(targetEntity: User::class)]
    #[ORM\JoinTable(name: 'scheduled_round_user')]
    private Collection $agents;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\OneToMany(targetEntity: RoundExecution::class, mappedBy: 'scheduledRound', cascade: ['persist'])]
    private Collection $executions;

    #[ORM\OneToMany(targetEntity: MissedRoundAlert::class, mappedBy: 'scheduledRound', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $missedAlerts;

    public function __construct()
    {
        $this->agents = new ArrayCollection();
        $this->executions = new ArrayCollection();
        $this->missedAlerts = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getScheduledTime(): ?\DateTimeImmutable
    {
        return $this->scheduledTime;
    }

    public function setScheduledTime(\DateTimeImmutable $scheduledTime): static
    {
        $this->scheduledTime = $scheduledTime;

        return $this;
    }

    public function getToleranceMinutes(): int
    {
        return $this->toleranceMinutes;
    }

    public function setToleranceMinutes(int $toleranceMinutes): static
    {
        $this->toleranceMinutes = $toleranceMinutes;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getRecurringPattern(): ?string
    {
        return $this->recurringPattern;
    }

    public function setRecurringPattern(?string $recurringPattern): static
    {
        $this->recurringPattern = $recurringPattern;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getAgents(): Collection
    {
        return $this->agents;
    }

    public function addAgent(User $agent): static
    {
        if (!$this->agents->contains($agent)) {
            $this->agents->add($agent);
        }

        return $this;
    }

    public function removeAgent(User $agent): static
    {
        $this->agents->removeElement($agent);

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    /**
     * @return Collection<int, RoundExecution>
     */
    public function getExecutions(): Collection
    {
        return $this->executions;
    }

    /**
     * @return Collection<int, MissedRoundAlert>
     */
    public function getMissedAlerts(): Collection
    {
        return $this->missedAlerts;
    }

    /**
     * Check if the given time is within the allowed window for this scheduled round
     */
    public function isInTimeWindow(\DateTimeInterface $now): bool
    {
        $scheduledDateTime = \DateTime::createFromFormat('H:i:s', $this->scheduledTime->format('H:i:s'));
        $nowTime = \DateTime::createFromFormat('H:i:s', $now->format('H:i:s'));

        $diffMinutes = ($nowTime->getTimestamp() - $scheduledDateTime->getTimestamp()) / 60;

        return $diffMinutes >= -$this->toleranceMinutes && $diffMinutes <= $this->toleranceMinutes;
    }

    /**
     * Get the start of the time window (scheduled time - tolerance)
     */
    public function getStartWindow(\DateTimeInterface $date): \DateTimeImmutable
    {
        $time = \DateTime::createFromFormat('H:i:s', $this->scheduledTime->format('H:i:s'));
        $time->modify("-{$this->toleranceMinutes} minutes");

        return \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $date->format('Y-m-d') . ' ' . $time->format('H:i:s')
        );
    }

    /**
     * Get the end of the time window (scheduled time + tolerance)
     */
    public function getEndWindow(\DateTimeInterface $date): \DateTimeImmutable
    {
        $time = \DateTime::createFromFormat('H:i:s', $this->scheduledTime->format('H:i:s'));
        $time->modify("+{$this->toleranceMinutes} minutes");

        return \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i:s',
            $date->format('Y-m-d') . ' ' . $time->format('H:i:s')
        );
    }

    public function getAgentNames(): string
    {
        return implode(', ', $this->agents->map(fn(User $u) => $u->getPrenom() . ' ' . $u->getNom())->toArray());
    }
}
