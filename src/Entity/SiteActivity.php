<?php

namespace App\Entity;

use App\Repository\SiteActivityRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SiteActivityRepository::class)]
#[ORM\Table(name: 'site_activity', indexes: [
    new ORM\Index(columns: ['last_activity_at'], name: 'idx_site_activity_last'),
    new ORM\Index(columns: ['alert_sent_at'], name: 'idx_site_activity_alert'),
])]
class SiteActivity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $lastActivityAt;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $alertSentAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLastActivityAt(): \DateTimeInterface
    {
        return $this->lastActivityAt;
    }

    public function setLastActivityAt(\DateTimeInterface $lastActivityAt): self
    {
        $this->lastActivityAt = $lastActivityAt;
        return $this;
    }

    public function getAlertSentAt(): ?\DateTimeInterface
    {
        return $this->alertSentAt;
    }

    public function setAlertSentAt(?\DateTimeInterface $alertSentAt): self
    {
        $this->alertSentAt = $alertSentAt;
        return $this;
    }
}
