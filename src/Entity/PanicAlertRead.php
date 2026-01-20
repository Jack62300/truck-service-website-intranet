<?php

namespace App\Entity;

use App\Repository\PanicAlertReadRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PanicAlertReadRepository::class)]
#[ORM\Table(name: 'panic_alert_read')]
#[ORM\Index(columns: ['read_at'], name: 'idx_panic_read_at')]
#[ORM\UniqueConstraint(name: 'uniq_panic_alert_user', columns: ['panic_alert_id', 'user_id'])]
class PanicAlertRead
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: PanicAlert::class, inversedBy: 'reads')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PanicAlert $panicAlert;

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

    public function getPanicAlert(): PanicAlert
    {
        return $this->panicAlert;
    }

    public function setPanicAlert(PanicAlert $panicAlert): self
    {
        $this->panicAlert = $panicAlert;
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
