<?php

namespace App\Entity;

use App\Repository\ControleVehiculeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ControleVehiculeRepository::class)]
#[ORM\Table(name: 'controle_vehicule', indexes: [
    new ORM\Index(columns: ['date_controle'], name: 'idx_controle_date'),
    new ORM\Index(columns: ['valide'], name: 'idx_controle_valide'),
])]
class ControleVehicule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Option: stocker agent en texte (plus simple)
    #[ORM\Column(length: 120)]
    private string $agent = '';

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $dateControle;

    #[ORM\Column(type: 'time_immutable')]
    private \DateTimeImmutable $heurePrise;

    #[ORM\Column(type: 'time_immutable', nullable: true)]
    private ?\DateTimeImmutable $heureFin = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $valide = false;

    // Observations / utilisation (cases)
    #[ORM\Column(options: ['default' => false])]
    private bool $bruitSuspect = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $problemeFreinage = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $directionDifficile = false;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $observations = null;

    #[ORM\OneToMany(mappedBy: 'controle', targetEntity: ControleItemResultat::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $resultats;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageName = null;

    /** @var string[] */
    #[ORM\Column(type: 'json', nullable: true)]
    private array $photos = [];

    public function __construct()
    {
        $this->dateControle = new \DateTimeImmutable();
        $this->heurePrise = new \DateTimeImmutable('now');
        $this->resultats = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getAgent(): string { return $this->agent; }
    public function setAgent(string $agent): self { $this->agent = $agent; return $this; }

    public function getDateControle(): \DateTimeImmutable { return $this->dateControle; }
    public function setDateControle(\DateTimeImmutable $dateControle): self { $this->dateControle = $dateControle; return $this; }

    public function getHeurePrise(): \DateTimeImmutable { return $this->heurePrise; }
    public function setHeurePrise(\DateTimeImmutable $heurePrise): self { $this->heurePrise = $heurePrise; return $this; }

    public function getHeureFin(): ?\DateTimeImmutable { return $this->heureFin; }
    public function setHeureFin(?\DateTimeImmutable $heureFin): self { $this->heureFin = $heureFin; return $this; }

    public function isValide(): bool { return $this->valide; }
    public function setValide(bool $valide): self { $this->valide = $valide; return $this; }

    public function isBruitSuspect(): bool { return $this->bruitSuspect; }
    public function setBruitSuspect(bool $v): self { $this->bruitSuspect = $v; return $this; }

    public function isProblemeFreinage(): bool { return $this->problemeFreinage; }
    public function setProblemeFreinage(bool $v): self { $this->problemeFreinage = $v; return $this; }

    public function isDirectionDifficile(): bool { return $this->directionDifficile; }
    public function setDirectionDifficile(bool $v): self { $this->directionDifficile = $v; return $this; }

    public function getObservations(): ?string { return $this->observations; }
    public function setObservations(?string $observations): self { $this->observations = $observations; return $this; }

    /** @return Collection<int, ControleItemResultat> */
    public function getResultats(): Collection { return $this->resultats; }

    public function addResultat(ControleItemResultat $r): self
    {
        if (!$this->resultats->contains($r)) {
            $this->resultats->add($r);
            $r->setControle($this);
        }
        return $this;
    }

    public function removeResultat(ControleItemResultat $r): self
    {
        if ($this->resultats->removeElement($r)) {
            if ($r->getControle() === $this) {
                $r->setControle(null);
            }
        }
        return $this;
    }

    public function getImageName(): ?string
    {
        return $this->imageName;
    }

    public function setImageName(?string $imageName): self
    {
        $this->imageName = $imageName;
        return $this;
    }

    /** @return string[] */
    public function getPhotos(): array
    {
        return $this->photos ?? [];
    }

    /** @param string[] $photos */
    public function setPhotos(array $photos): self
    {
        $this->photos = $photos;
        return $this;
    }

    public function addPhoto(string $filename): self
    {
        if (!in_array($filename, $this->photos, true)) {
            $this->photos[] = $filename;
        }
        return $this;
    }

    /**
     * Get all images (both legacy imageName and new photos array)
     * @return string[]
     */
    public function getAllPhotos(): array
    {
        $all = $this->photos ?? [];
        if ($this->imageName && !in_array($this->imageName, $all, true)) {
            array_unshift($all, $this->imageName);
        }
        return $all;
    }
}
