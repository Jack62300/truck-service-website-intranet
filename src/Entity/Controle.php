<?php

namespace App\Entity;

use App\Repository\ControleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ControleRepository::class)]
class Controle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $agent;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $dateHeure;

    #[ORM\OneToMany(mappedBy: 'controle', targetEntity: ControleVelo::class, cascade: ['persist'], orphanRemoval: true)]
    private Collection $velos;

    public function __construct()
    {
        $this->velos = new ArrayCollection();
        $this->dateHeure = new \DateTime();
    }

    public function getId(): ?int { return $this->id; }

    public function getAgent(): string { return $this->agent; }
    public function setAgent(string $agent): self { $this->agent = $agent; return $this; }

    public function getDateHeure(): \DateTimeInterface { return $this->dateHeure; }
    public function setDateHeure(\DateTimeInterface $dateHeure): self { $this->dateHeure = $dateHeure; return $this; }

    public function getVelos(): Collection { return $this->velos; }

    public function addVelo(ControleVelo $velo): self
    {
        if (!$this->velos->contains($velo)) {
            $this->velos->add($velo);
            $velo->setControle($this);
        }
        return $this;
    }
}
