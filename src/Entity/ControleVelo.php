<?php

// src/Entity/ControleVelo.php
namespace App\Entity;

use App\Repository\ControleVeloRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ControleVeloRepository::class)]
class ControleVelo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $numeroVelo;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $observation = null;

    #[ORM\ManyToOne(inversedBy: 'velos')]
    #[ORM\JoinColumn(nullable: false)]
    private Controle $controle;

    public function getId(): ?int { return $this->id; }

    public function getNumeroVelo(): int { return $this->numeroVelo; }
    public function setNumeroVelo(int $numeroVelo): self { $this->numeroVelo = $numeroVelo; return $this; }

    public function getObservation(): ?string { return $this->observation; }
    public function setObservation(?string $observation): self { $this->observation = $observation; return $this; }

    public function getControle(): Controle { return $this->controle; }
    public function setControle(Controle $controle): self { $this->controle = $controle; return $this; }
}
