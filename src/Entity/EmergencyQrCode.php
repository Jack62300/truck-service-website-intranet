<?php

namespace App\Entity;

use App\Repository\EmergencyQrCodeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmergencyQrCodeRepository::class)]
#[ORM\Table(name: 'emergency_qr_code')]
#[ORM\Index(columns: ['token'], name: 'idx_emergency_qr_token')]
#[ORM\Index(columns: ['is_active'], name: 'idx_emergency_qr_active')]
class EmergencyQrCode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[ORM\Column(length: 500, unique: true, nullable: true)]
    private ?string $token = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'boolean', name: 'is_active')]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'last_alert_at', nullable: true)]
    private ?\DateTimeImmutable $lastAlertAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    /** @var Collection<int, EmergencyQrAlert> */
    #[ORM\OneToMany(mappedBy: 'qrCode', targetEntity: EmergencyQrAlert::class, cascade: ['remove'])]
    private Collection $alerts;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->alerts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(?string $token): self
    {
        $this->token = $token;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastAlertAt(): ?\DateTimeImmutable
    {
        return $this->lastAlertAt;
    }

    public function setLastAlertAt(?\DateTimeImmutable $lastAlertAt): self
    {
        $this->lastAlertAt = $lastAlertAt;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    /**
     * @return Collection<int, EmergencyQrAlert>
     */
    public function getAlerts(): Collection
    {
        return $this->alerts;
    }

    public function getAlertsCount(): int
    {
        return $this->alerts->count();
    }
}
