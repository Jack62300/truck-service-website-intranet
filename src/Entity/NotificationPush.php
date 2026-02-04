<?php

namespace App\Entity;

use App\Repository\NotificationPushRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationPushRepository::class)]
#[ORM\Table(name: 'notification_push', indexes: [
    new ORM\Index(columns: ['created_at'], name: 'idx_notification_created_at'),
    new ORM\Index(columns: ['type'], name: 'idx_notification_type'),
    new ORM\Index(columns: ['target_user_id'], name: 'idx_notification_target_user'),
    new ORM\Index(columns: ['created_by_id'], name: 'idx_notification_created_by'),
    new ORM\Index(columns: ['is_active'], name: 'idx_notification_active'),
    new ORM\Index(columns: ['expires_at'], name: 'idx_notification_expires'),
])]
class NotificationPush
{
    public const TYPE_GENERAL = 'GENERAL';
    public const TYPE_SPECIFIC = 'SPECIFIC';

    public const NIVEAU_URGENT = 'urgent';
    public const NIVEAU_INFORMATION = 'information';
    public const NIVEAU_CONSIGNE = 'consigne';
    public const NIVEAU_RAPPEL = 'rappel';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $type;

    #[ORM\Column(length: 20, options: ['default' => 'information'])]
    private string $niveau = self::NIVEAU_INFORMATION;

    #[ORM\Column(type: 'text')]
    private string $message;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $targetUser = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $createdBy;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\OneToMany(mappedBy: 'notification', targetEntity: NotificationPushRead::class, cascade: ['remove'])]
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

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getNiveau(): string
    {
        return $this->niveau;
    }

    public function setNiveau(string $niveau): self
    {
        $this->niveau = $niveau;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getTargetUser(): ?User
    {
        return $this->targetUser;
    }

    public function setTargetUser(?User $targetUser): self
    {
        $this->targetUser = $targetUser;
        return $this;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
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

    /**
     * @return Collection<int, NotificationPushRead>
     */
    public function getReads(): Collection
    {
        return $this->reads;
    }

    public function isExpired(): bool
    {
        if (!$this->expiresAt) {
            return false;
        }
        return $this->expiresAt < new \DateTimeImmutable();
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
