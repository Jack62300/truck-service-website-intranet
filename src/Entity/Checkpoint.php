<?php

namespace App\Entity;

use App\Repository\CheckpointRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CheckpointRepository::class)]
#[ORM\Table(name: 'checkpoint')]
#[ORM\Index(columns: ['identifier'], name: 'idx_checkpoint_identifier')]
#[ORM\Index(columns: ['type'], name: 'idx_checkpoint_type')]
#[ORM\Index(columns: ['sector'], name: 'idx_checkpoint_sector')]
#[ORM\Index(columns: ['created_at'], name: 'idx_checkpoint_created_at')]
#[ORM\UniqueConstraint(name: 'unique_checkpoint_identifier', columns: ['identifier'])]
#[ORM\HasLifecycleCallbacks]
class Checkpoint
{
    public const TYPE_START = 'start';
    public const TYPE_CHECKPOINT = 'checkpoint';
    public const TYPE_END = 'end';

    public const TYPES = [
        self::TYPE_START => 'Départ',
        self::TYPE_CHECKPOINT => 'Point de contrôle',
        self::TYPE_END => 'Arrivée',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'L\'identifiant est obligatoire')]
    #[Assert\Length(max: 100, maxMessage: 'L\'identifiant ne peut pas dépasser {{ limit }} caractères')]
    private ?string $identifier = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le libellé est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le libellé ne peut pas dépasser {{ limit }} caractères')]
    private ?string $label = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Le type est obligatoire')]
    #[Assert\Choice(choices: [self::TYPE_START, self::TYPE_CHECKPOINT, self::TYPE_END], message: 'Type de checkpoint invalide')]
    private ?string $type = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $instructions = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $qrToken = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $qrGeneratedAt = null;

    /**
     * Secteur du checkpoint: exploitation ou securite
     */
    #[ORM\Column(length: 50, options: ['default' => 'exploitation'])]
    #[Assert\NotBlank(message: 'Le secteur est obligatoire')]
    #[Assert\Choice(choices: [User::SECTOR_EXPLOITATION, User::SECTOR_SECURITE], message: 'Secteur invalide')]
    private string $sector = 'exploitation';

    /**
     * Client associé (pour les checkpoints sécurité uniquement)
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

    #[ORM\OneToMany(targetEntity: RouteCheckpoint::class, mappedBy: 'checkpoint', orphanRemoval: true)]
    private Collection $routeCheckpoints;

    #[ORM\OneToMany(targetEntity: CheckpointScan::class, mappedBy: 'checkpoint')]
    private Collection $scans;

    public function __construct()
    {
        $this->routeCheckpoints = new ArrayCollection();
        $this->scans = new ArrayCollection();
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

    public function getIdentifier(): ?string
    {
        return $this->identifier;
    }

    public function setIdentifier(string $identifier): static
    {
        $this->identifier = $identifier;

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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getTypeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getInstructions(): ?string
    {
        return $this->instructions;
    }

    public function setInstructions(?string $instructions): static
    {
        $this->instructions = $instructions;

        return $this;
    }

    public function getQrToken(): ?string
    {
        return $this->qrToken;
    }

    public function setQrToken(?string $qrToken): static
    {
        $this->qrToken = $qrToken;

        return $this;
    }

    public function getQrGeneratedAt(): ?\DateTimeImmutable
    {
        return $this->qrGeneratedAt;
    }

    public function setQrGeneratedAt(?\DateTimeImmutable $qrGeneratedAt): static
    {
        $this->qrGeneratedAt = $qrGeneratedAt;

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
            $routeCheckpoint->setCheckpoint($this);
        }

        return $this;
    }

    public function removeRouteCheckpoint(RouteCheckpoint $routeCheckpoint): static
    {
        if ($this->routeCheckpoints->removeElement($routeCheckpoint)) {
            if ($routeCheckpoint->getCheckpoint() === $this) {
                $routeCheckpoint->setCheckpoint(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CheckpointScan>
     */
    public function getScans(): Collection
    {
        return $this->scans;
    }

    public function isStart(): bool
    {
        return $this->type === self::TYPE_START;
    }

    public function isEnd(): bool
    {
        return $this->type === self::TYPE_END;
    }

    public function isCheckpoint(): bool
    {
        return $this->type === self::TYPE_CHECKPOINT;
    }
}
