<?php

namespace App\Entity;

use App\Repository\NotificationPushReadRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationPushReadRepository::class)]
#[ORM\Table(name: 'notification_push_read')]
#[ORM\UniqueConstraint(name: 'unique_notification_user', columns: ['notification_id', 'user_id'])]
#[ORM\Index(columns: ['read_at'], name: 'idx_read_at')]
class NotificationPushRead
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: NotificationPush::class, inversedBy: 'reads')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private NotificationPush $notification;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $readAt;

    public function __construct()
    {
        $this->readAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNotification(): NotificationPush
    {
        return $this->notification;
    }

    public function setNotification(NotificationPush $notification): self
    {
        $this->notification = $notification;
        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getReadAt(): \DateTimeImmutable
    {
        return $this->readAt;
    }

    public function setReadAt(\DateTimeImmutable $readAt): self
    {
        $this->readAt = $readAt;
        return $this;
    }
}
