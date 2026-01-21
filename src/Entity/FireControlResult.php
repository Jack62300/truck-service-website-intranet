<?php

namespace App\Entity;

use App\Repository\FireControlResultRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FireControlResultRepository::class)]
#[ORM\Table(name: 'fire_control_result')]
class FireControlResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'results')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?FireControl $control = null;

    #[ORM\ManyToOne(inversedBy: 'results')]
    #[ORM\JoinColumn(nullable: false)]
    private ?FireControlPoint $controlPoint = null;

    #[ORM\Column]
    private bool $isOk = true;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $comment = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getControl(): ?FireControl
    {
        return $this->control;
    }

    public function setControl(?FireControl $control): static
    {
        $this->control = $control;
        return $this;
    }

    public function getControlPoint(): ?FireControlPoint
    {
        return $this->controlPoint;
    }

    public function setControlPoint(?FireControlPoint $controlPoint): static
    {
        $this->controlPoint = $controlPoint;
        return $this;
    }

    public function isOk(): bool
    {
        return $this->isOk;
    }

    public function setIsOk(bool $isOk): static
    {
        $this->isOk = $isOk;
        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;
        return $this;
    }
}
