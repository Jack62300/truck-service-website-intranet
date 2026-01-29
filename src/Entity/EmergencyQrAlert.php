<?php

namespace App\Entity;

use App\Repository\EmergencyQrAlertRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmergencyQrAlertRepository::class)]
#[ORM\Table(name: 'emergency_qr_alert')]
#[ORM\Index(columns: ['created_at'], name: 'idx_emergency_alert_created')]
#[ORM\Index(columns: ['is_active'], name: 'idx_emergency_alert_active')]
class EmergencyQrAlert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EmergencyQrCode::class, inversedBy: 'alerts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?EmergencyQrCode $qrCode = null;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $accuracy = null;

    #[ORM\Column(type: 'boolean', name: 'is_active')]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable', name: 'resolved_at', nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $resolvedBy = null;

    #[ORM\Column(length: 500, name: 'user_agent', nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $reason = null;

    #[ORM\OneToMany(targetEntity: EmergencyQrAlertRead::class, mappedBy: 'emergencyQrAlert', cascade: ['persist', 'remove'])]
    private Collection $reads;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->reads = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQrCode(): ?EmergencyQrCode
    {
        return $this->qrCode;
    }

    public function setQrCode(?EmergencyQrCode $qrCode): self
    {
        $this->qrCode = $qrCode;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(?string $latitude): self
    {
        $this->latitude = $latitude;
        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(?string $longitude): self
    {
        $this->longitude = $longitude;
        return $this;
    }

    public function getAccuracy(): ?int
    {
        return $this->accuracy;
    }

    public function setAccuracy(?int $accuracy): self
    {
        $this->accuracy = $accuracy;
        return $this;
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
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

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function setResolvedAt(?\DateTimeImmutable $resolvedAt): self
    {
        $this->resolvedAt = $resolvedAt;
        return $this;
    }

    public function getResolvedBy(): ?User
    {
        return $this->resolvedBy;
    }

    public function setResolvedBy(?User $resolvedBy): self
    {
        $this->resolvedBy = $resolvedBy;
        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): self
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): self
    {
        $this->reason = $reason;
        return $this;
    }

    public function resolve(User $by): self
    {
        $this->isActive = false;
        $this->resolvedAt = new \DateTimeImmutable();
        $this->resolvedBy = $by;
        return $this;
    }

    public function getReads(): Collection
    {
        return $this->reads;
    }

    public function isReadBy(User $user): bool
    {
        foreach ($this->reads as $read) {
            if ($read->getUser()->getId() === $user->getId()) {
                return true;
            }
        }
        return false;
    }

    public function getZoneName(): string
    {
        return $this->qrCode?->getName() ?? 'Zone inconnue';
    }
}
