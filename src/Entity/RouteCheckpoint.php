<?php

namespace App\Entity;

use App\Repository\RouteCheckpointRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RouteCheckpointRepository::class)]
#[ORM\Table(name: 'route_checkpoint')]
#[ORM\Index(columns: ['route_id'], name: 'idx_route_checkpoint_route')]
#[ORM\Index(columns: ['route_id', 'sequence_order'], name: 'idx_route_checkpoint_order')]
#[ORM\UniqueConstraint(name: 'unique_route_checkpoint', columns: ['route_id', 'checkpoint_id'])]
class RouteCheckpoint
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PatrolRoute::class, inversedBy: 'routeCheckpoints')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?PatrolRoute $route = null;

    #[ORM\ManyToOne(targetEntity: Checkpoint::class, inversedBy: 'routeCheckpoints')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Checkpoint $checkpoint = null;

    #[ORM\Column(type: Types::INTEGER)]
    private ?int $sequenceOrder = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\OneToMany(targetEntity: CheckpointScan::class, mappedBy: 'routeCheckpoint', cascade: ['persist'], orphanRemoval: true)]
    private Collection $scans;

    public function __construct()
    {
        $this->scans = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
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

    public function getCheckpoint(): ?Checkpoint
    {
        return $this->checkpoint;
    }

    public function setCheckpoint(?Checkpoint $checkpoint): static
    {
        $this->checkpoint = $checkpoint;

        return $this;
    }

    public function getSequenceOrder(): ?int
    {
        return $this->sequenceOrder;
    }

    public function setSequenceOrder(int $sequenceOrder): static
    {
        $this->sequenceOrder = $sequenceOrder;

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
     * @return Collection<int, CheckpointScan>
     */
    public function getScans(): Collection
    {
        return $this->scans;
    }
}
