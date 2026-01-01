<?php

namespace App\Entity;

use App\Repository\ControleItemResultatRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ControleItemResultatRepository::class)]
#[ORM\Table(name: 'controle_item_resultat')]
#[ORM\UniqueConstraint(name: 'uniq_controle_item', columns: ['controle_id', 'item_id'])]
class ControleItemResultat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'resultats')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ControleVehicule $controle = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?ControleItem $item = null;

    // true = OK, false = Problème
    #[ORM\Column(options: ['default' => true])]
    private bool $ok = true;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $commentaire = null;

    public function getId(): ?int { return $this->id; }

    public function getControle(): ?ControleVehicule { return $this->controle; }
    public function setControle(?ControleVehicule $controle): self { $this->controle = $controle; return $this; }

    public function getItem(): ?ControleItem { return $this->item; }
    public function setItem(?ControleItem $item): self { $this->item = $item; return $this; }

    public function isOk(): bool { return $this->ok; }
    public function setOk(bool $ok): self { $this->ok = $ok; return $this; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): self { $this->commentaire = $commentaire; return $this; }
}
