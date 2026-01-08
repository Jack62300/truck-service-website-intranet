<?php

namespace App\Entity;

use App\Repository\PanicAlertRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PanicAlertRepository::class)]
#[ORM\Table(name: 'panic_alert')]
#[ORM\Index(columns: ['created_at'], name: 'idx_panic_created_at')]
#[ORM\Index(columns: ['is_active'], name: 'idx_panic_is_active')]
class PanicAlert
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Agent déclencheur
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $triggeredBy = null;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(mappedBy: 'panicAlert', targetEntity: PanicAlertRead::class, cascade: ['remove'])]
    private Collection $reads;

    // Message optionnel (tu peux laisser vide)
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    // Géolocalisation
    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 7, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $accuracy = null;

    // Pour supervision : alerte active/non traitée
    #[ORM\Column(type: 'boolean', name: 'is_active')]
    private bool $isActive = true;

    #[ORM\Column(type: 'datetime_immutable', name: 'resolved_at', nullable: true)]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $resolvedBy = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->reads = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTriggeredBy(): ?User { return $this->triggeredBy; }
    public function setTriggeredBy(User $u): self { $this->triggeredBy = $u; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $m): self { $this->message = $m; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $a): self { $this->isActive = $a; return $this; }

    public function getResolvedAt(): ?\DateTimeImmutable { return $this->resolvedAt; }
    public function setResolvedAt(?\DateTimeImmutable $dt): self { $this->resolvedAt = $dt; return $this; }

    public function getResolvedBy(): ?User { return $this->resolvedBy; }
    public function setResolvedBy(?User $u): self { $this->resolvedBy = $u; return $this; }

    public function resolve(User $admin): self
    {
        $this->isActive = false;
        $this->resolvedAt = new \DateTimeImmutable();
        $this->resolvedBy = $admin;
        return $this;
    }

    public function getAgentFullName(): string
    {
        return trim(($this->triggeredBy?->getPrenom() ?? '').' '.($this->triggeredBy?->getNom() ?? ''));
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

    /**
     * @return Collection<int, PanicAlertRead>
     */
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
}
