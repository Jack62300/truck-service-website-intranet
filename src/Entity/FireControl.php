<?php

namespace App\Entity;

use App\Repository\FireControlRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FireControlRepository::class)]
#[ORM\Table(name: 'fire_control', indexes: [
    new ORM\Index(columns: ['equipment_id'], name: 'idx_fire_control_equipment'),
    new ORM\Index(columns: ['agent_id'], name: 'idx_fire_control_agent'),
    new ORM\Index(columns: ['controlled_at'], name: 'idx_fire_control_date'),
    new ORM\Index(columns: ['status'], name: 'idx_fire_control_status'),
])]
class FireControl
{
    public const STATUS_OK = 'ok';
    public const STATUS_ANOMALY = 'anomaly';
    public const STATUS_OUT_OF_SERVICE = 'out_of_service';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'controls')]
    #[ORM\JoinColumn(nullable: false)]
    private ?FireEquipment $equipment = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $agent = null;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_OK;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $controlledAt = null;

    /** @var Collection<int, FireControlPhoto> */
    #[ORM\OneToMany(mappedBy: 'control', targetEntity: FireControlPhoto::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $photos;

    /** @var Collection<int, FireControlResult> */
    #[ORM\OneToMany(mappedBy: 'control', targetEntity: FireControlResult::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $results;

    public function __construct()
    {
        $this->controlledAt = new \DateTimeImmutable();
        $this->photos = new ArrayCollection();
        $this->results = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipment(): ?FireEquipment
    {
        return $this->equipment;
    }

    public function setEquipment(?FireEquipment $equipment): static
    {
        $this->equipment = $equipment;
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;
        return $this;
    }

    public function getControlledAt(): ?\DateTimeImmutable
    {
        return $this->controlledAt;
    }

    public function setControlledAt(\DateTimeImmutable $controlledAt): static
    {
        $this->controlledAt = $controlledAt;
        return $this;
    }

    public function isOk(): bool
    {
        return $this->status === self::STATUS_OK;
    }

    public function isAnomaly(): bool
    {
        return $this->status === self::STATUS_ANOMALY;
    }

    public function isOutOfService(): bool
    {
        return $this->status === self::STATUS_OUT_OF_SERVICE;
    }

    public static function getStatusChoices(): array
    {
        return [
            'Conforme' => self::STATUS_OK,
            'Anomalie' => self::STATUS_ANOMALY,
            'Hors service' => self::STATUS_OUT_OF_SERVICE,
        ];
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_OK => 'Conforme',
            self::STATUS_ANOMALY => 'Anomalie',
            self::STATUS_OUT_OF_SERVICE => 'Hors service',
            default => 'Inconnu',
        };
    }

    public function getStatusColor(): string
    {
        return match ($this->status) {
            self::STATUS_OK => 'success',
            self::STATUS_ANOMALY => 'warning',
            self::STATUS_OUT_OF_SERVICE => 'danger',
            default => 'secondary',
        };
    }

    /**
     * @return Collection<int, FireControlPhoto>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(FireControlPhoto $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setControl($this);
        }
        return $this;
    }

    public function removePhoto(FireControlPhoto $photo): static
    {
        if ($this->photos->removeElement($photo)) {
            if ($photo->getControl() === $this) {
                $photo->setControl(null);
            }
        }
        return $this;
    }

    public function hasPhotos(): bool
    {
        return !$this->photos->isEmpty();
    }

    /**
     * @return Collection<int, FireControlResult>
     */
    public function getResults(): Collection
    {
        return $this->results;
    }

    public function addResult(FireControlResult $result): static
    {
        if (!$this->results->contains($result)) {
            $this->results->add($result);
            $result->setControl($this);
        }
        return $this;
    }

    public function removeResult(FireControlResult $result): static
    {
        if ($this->results->removeElement($result)) {
            if ($result->getControl() === $this) {
                $result->setControl(null);
            }
        }
        return $this;
    }

    public function hasFailedCheckpoints(): bool
    {
        return $this->results->exists(fn($key, FireControlResult $r) => !$r->isOk());
    }

    public function getFailedCheckpointsCount(): int
    {
        return $this->results->filter(fn(FireControlResult $r) => !$r->isOk())->count();
    }

    public function getPassedCheckpointsCount(): int
    {
        return $this->results->filter(fn(FireControlResult $r) => $r->isOk())->count();
    }
}
