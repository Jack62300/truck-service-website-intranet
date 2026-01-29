<?php

namespace App\Entity;

use App\Repository\EmergencyQrAlertReadRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmergencyQrAlertReadRepository::class)]
#[ORM\Table(name: 'emergency_qr_alert_read')]
#[ORM\Index(columns: ['read_at'], name: 'idx_emergency_qr_read_at')]
#[ORM\UniqueConstraint(name: 'uniq_emergency_qr_alert_user', columns: ['emergency_qr_alert_id', 'user_id'])]
class EmergencyQrAlertRead
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EmergencyQrAlert::class, inversedBy: 'reads')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private EmergencyQrAlert $emergencyQrAlert;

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

    public function getEmergencyQrAlert(): EmergencyQrAlert
    {
        return $this->emergencyQrAlert;
    }

    public function setEmergencyQrAlert(EmergencyQrAlert $alert): self
    {
        $this->emergencyQrAlert = $alert;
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
}
