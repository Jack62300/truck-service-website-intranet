<?php

namespace App\Entity;

use App\Repository\SiteActivityRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SiteActivityRepository::class)]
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
