<?php

namespace App\Entity;

use App\Repository\ConsumableRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConsumableRepository::class)]
#[ORM\Table(name: 'consumables')]
class Consumable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    private ?string $type = null; // 'sac' pour sel/lessive, 'percentage' pour gaz

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $unit = null; // 'sacs', '%'

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $currentStock = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $initialStock = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $alertThreshold = null; // Seuil d'alerte

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $location = null; // Lieu de stockage

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?bool $isActive = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, ConsumableLog>
     */
    #[ORM\OneToMany(targetEntity: ConsumableLog::class, mappedBy: 'consumable', orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $logs;

    public function __construct()
    {
        $this->logs = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->isActive = true;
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

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function setUnit(?string $unit): static
    {
        $this->unit = $unit;
        return $this;
    }

    public function getCurrentStock(): ?string
    {
        return $this->currentStock;
    }

    public function setCurrentStock(string $currentStock): static
    {
        $this->currentStock = $currentStock;
        return $this;
    }

    public function getInitialStock(): ?string
    {
        return $this->initialStock;
    }

    public function setInitialStock(?string $initialStock): static
    {
        $this->initialStock = $initialStock;
        return $this;
    }

    public function getAlertThreshold(): ?string
    {
        return $this->alertThreshold;
    }

    public function setAlertThreshold(?string $alertThreshold): static
    {
        $this->alertThreshold = $alertThreshold;
        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;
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

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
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

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /**
     * @return Collection<int, ConsumableLog>
     */
    public function getLogs(): Collection
    {
        return $this->logs;
    }

    public function addLog(ConsumableLog $log): static
    {
        if (!$this->logs->contains($log)) {
            $this->logs->add($log);
            $log->setConsumable($this);
        }
        return $this;
    }

    public function removeLog(ConsumableLog $log): static
    {
        if ($this->logs->removeElement($log)) {
            if ($log->getConsumable() === $this) {
                $log->setConsumable(null);
            }
        }
        return $this;
    }

    /**
     * Vérifie si le stock est en alerte
     */
    public function isLowStock(): bool
    {
        if ($this->alertThreshold === null) {
            return false;
        }
        return (float) $this->currentStock <= (float) $this->alertThreshold;
    }

    /**
     * Calcule le pourcentage de stock restant
     */
    public function getStockPercentage(): ?float
    {
        if ($this->initialStock === null || (float) $this->initialStock === 0.0) {
            return null;
        }
        return ((float) $this->currentStock / (float) $this->initialStock) * 100;
    }
}
