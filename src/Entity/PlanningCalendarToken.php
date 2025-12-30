<?php

namespace App\Entity;

use App\Repository\PlanningCalendarTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlanningCalendarTokenRepository::class)]
#[ORM\Table(name: 'planning_calendar_token')]
#[ORM\UniqueConstraint(name: 'uniq_planning_calendar_token_user', columns: ['user_id'])]
#[ORM\UniqueConstraint(name: 'uniq_planning_calendar_token_token', columns: ['token'])]
class PlanningCalendarToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 64, unique: true)]
    private string $token;

    #[ORM\Column(options: ['default' => true])]
    private bool $enabled = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->token = bin2hex(random_bytes(32));
    }

    public function getId(): ?int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(User $user): self { $this->user = $user; return $this; }

    public function getToken(): string { return $this->token; }

    public function isEnabled(): bool { return $this->enabled; }
    public function setEnabled(bool $enabled): self { $this->enabled = $enabled; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
