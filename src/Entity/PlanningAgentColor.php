<?php

namespace App\Entity;

use App\Repository\PlanningAgentColorRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlanningAgentColorRepository::class)]
#[ORM\Table(name: 'planning_agent_color')]
#[ORM\UniqueConstraint(name: 'uniq_planning_agent_color_user', columns: ['user_id'])]
#[ORM\UniqueConstraint(name: 'uniq_planning_agent_color_color', columns: ['color_hex'])]
class PlanningAgentColor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 7, unique: true)]
    private string $colorHex = '#000000';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getColorHex(): string
    {
        return $this->colorHex;
    }

    public function setColorHex(string $colorHex): self
    {
        $this->colorHex = strtoupper($colorHex);
        return $this;
    }
}
