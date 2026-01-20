<?php

namespace App\Entity;

use App\Repository\SiteKeyRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SiteKeyRepository::class)]
class SiteKey
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $plombNumber = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'L\'intitulé est obligatoire')]
    private string $label = '';

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'La référence est obligatoire')]
    private string $reference = '';

    #[ORM\ManyToOne(targetEntity: Site::class, inversedBy: 'siteKeys')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Site $site = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlombNumber(): ?string
    {
        return $this->plombNumber;
    }

    public function setPlombNumber(?string $plombNumber): self
    {
        $this->plombNumber = $plombNumber;
        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;
        return $this;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function setReference(string $reference): self
    {
        $this->reference = $reference;
        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(?Site $site): self
    {
        $this->site = $site;
        return $this;
    }
}
