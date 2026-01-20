<?php

namespace App\Entity;

use App\Repository\PatrolRouteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PatrolRouteRepository::class)]
#[ORM\Table(name: 'patrol_route')]
#[ORM\Index(columns: ['is_active'], name: 'idx_patrol_route_is_active')]
#[ORM\Index(columns: ['created_at'], name: 'idx_patrol_route_created_at')]
#[ORM\HasLifecycleCallbacks]
class PatrolRoute
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom du parcours est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères')]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $isActive = true;

    /**
     * Secteur de la ronde: exploitation ou securite
     */
    #[ORM\Column(length: 50, options: ['default' => 'exploitation'])]
    #[Assert\NotBlank(message: 'Le secteur est obligatoire')]
    #[Assert\Choice(choices: [User::SECTOR_EXPLOITATION, User::SECTOR_SECURITE], message: 'Secteur invalide')]
    private string $sector = 'exploitation';

    /**
     * Client associé (pour les rondes sécurité uniquement)
     */
    #[ORM\ManyToOne(targetEntity: Client::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Client $client = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $updatedBy = null;

    #[ORM\OneToMany(targetEntity: RouteCheckpoint::class, mappedBy: 'route', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sequenceOrder' => 'ASC'])]
    private Collection $routeCheckpoints;

    #[ORM\OneToMany(targetEntity: ScheduledRound::class, mappedBy: 'route')]
    private Collection $scheduledRounds;

    #[ORM\OneToMany(targetEntity: RoundExecution::class, mappedBy: 'route')]
    private Collection $executions;

    public function __construct()
    {
        $this->routeCheckpoints = new ArrayCollection();
        $this->scheduledRounds = new ArrayCollection();
        $this->executions = new ArrayCollection();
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getSector(): string
    {
        return $this->sector;
    }

    public function setSector(string $sector): static
    {
        $this->sector = $sector;

        return $this;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): static
    {
        $this->client = $client;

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

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?User $updatedBy): static
    {
        $this->updatedBy = $updatedBy;

        return $this;
    }

    /**
     * @return Collection<int, RouteCheckpoint>
     */
    public function getRouteCheckpoints(): Collection
    {
        return $this->routeCheckpoints;
    }

    public function addRouteCheckpoint(RouteCheckpoint $routeCheckpoint): static
    {
        if (!$this->routeCheckpoints->contains($routeCheckpoint)) {
            $this->routeCheckpoints->add($routeCheckpoint);
            $routeCheckpoint->setRoute($this);
        }

        return $this;
    }

    public function removeRouteCheckpoint(RouteCheckpoint $routeCheckpoint): static
    {
        if ($this->routeCheckpoints->removeElement($routeCheckpoint)) {
            if ($routeCheckpoint->getRoute() === $this) {
                $routeCheckpoint->setRoute(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ScheduledRound>
     */
    public function getScheduledRounds(): Collection
    {
        return $this->scheduledRounds;
    }

    /**
     * @return Collection<int, RoundExecution>
     */
    public function getExecutions(): Collection
    {
        return $this->executions;
    }

    public function getCheckpointCount(): int
    {
        return $this->routeCheckpoints->count();
    }

    public function getOrderedCheckpoints(): array
    {
        $checkpoints = $this->routeCheckpoints->toArray();
        usort($checkpoints, fn(RouteCheckpoint $a, RouteCheckpoint $b) => $a->getSequenceOrder() <=> $b->getSequenceOrder());

        return array_map(fn(RouteCheckpoint $rc) => $rc->getCheckpoint(), $checkpoints);
    }
}
