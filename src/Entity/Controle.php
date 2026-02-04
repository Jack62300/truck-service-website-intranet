<?php

namespace App\Entity;

use App\Repository\ControleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ControleRepository::class)]
#[ORM\Table(name: 'controle', indexes: [
    new ORM\Index(columns: ['date_heure'], name: 'idx_controle_date_heure'),
    new ORM\Index(columns: ['agent'], name: 'idx_controle_agent'),
])]
class Controle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'L\'agent est obligatoire')]
    private string $agent;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: 'La date est obligatoire')]
    private \DateTimeImmutable $dateHeure;

    #[ORM\OneToMany(mappedBy: 'controle', targetEntity: ControleVelo::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $velos;

    public function __construct()
    {
        $this->velos = new ArrayCollection();
        $this->dateHeure = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getAgent(): string { return $this->agent; }
    public function setAgent(string $agent): self { $this->agent = $agent; return $this; }

    public function getDateHeure(): \DateTimeImmutable { return $this->dateHeure; }
    public function setDateHeure(\DateTimeImmutable $dateHeure): self { $this->dateHeure = $dateHeure; return $this; }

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
