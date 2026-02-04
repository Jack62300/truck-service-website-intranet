<?php

namespace App\Entity;

use App\Repository\EntryLogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EntryLogRepository::class)]
#[ORM\Table(name: 'entry_log', indexes: [
    new ORM\Index(columns: ['date_entree'], name: 'idx_entry_log_date_entree'),
    new ORM\Index(columns: ['date_sortie'], name: 'idx_entry_log_date_sortie'),
    new ORM\Index(columns: ['present'], name: 'idx_entry_log_present'),
])]
class EntryLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $nom;

    #[ORM\Column(length: 100)]
    private string $prenom;

    #[ORM\Column(length: 100)]
    private string $fonction;

    #[ORM\Column(length: 20)]
    private string $plaque;

    #[ORM\Column(length: 100)]
    private string $modeleVehicule;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?EntryType $typeEntree = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?EntryMotif $motif = null;

    #[ORM\Column]
    private bool $badgeVisiteur = false;

    #[ORM\Column]
    private \DateTimeImmutable $dateEntree;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateSortie = null;

    #[ORM\Column]
    private bool $present = true;

    #[ORM\Column(nullable: true)]
    private ?bool $badgeRestitue = null;

    public function __construct()
    {
        $this->dateEntree = new \DateTimeImmutable();
        $this->present = true;
    }

    /* =======================
       GETTERS / SETTERS
       ======================= */

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): self
    {
        $this->nom = $nom;
        return $this;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): self
    {
        $this->prenom = $prenom;
        return $this;
    }

    public function getFonction(): string
    {
        return $this->fonction;
    }

    public function setFonction(string $fonction): self
    {
        $this->fonction = $fonction;
        return $this;
    }

    public function getPlaque(): string
    {
        return $this->plaque;
    }

    public function setPlaque(string $plaque): self
    {
        $this->plaque = $plaque;
        return $this;
    }

    public function getModeleVehicule(): string
    {
        return $this->modeleVehicule;
    }

    public function setModeleVehicule(string $modeleVehicule): self
    {
        $this->modeleVehicule = $modeleVehicule;
        return $this;
    }

    public function getTypeEntree(): ?EntryType
    {
        return $this->typeEntree;
    }

    public function setTypeEntree(?EntryType $typeEntree): self
    {
        $this->typeEntree = $typeEntree;
        return $this;
    }

    public function getMotif(): ?EntryMotif
    {
        return $this->motif;
    }

    public function setMotif(?EntryMotif $motif): self
    {
        $this->motif = $motif;
        return $this;
    }

    public function isBadgeVisiteur(): bool
    {
        return $this->badgeVisiteur;
    }

    public function setBadgeVisiteur(bool $badgeVisiteur): self
    {
        $this->badgeVisiteur = $badgeVisiteur;
        return $this;
    }

    public function getDateEntree(): \DateTimeImmutable
    {
        return $this->dateEntree;
    }

    public function setDateEntree(\DateTimeImmutable $dateEntree): self
    {
        $this->dateEntree = $dateEntree;
        return $this;
    }

    public function getDateSortie(): ?\DateTimeImmutable
    {
        return $this->dateSortie;
    }

    public function setDateSortie(?\DateTimeImmutable $dateSortie): self
    {
        $this->dateSortie = $dateSortie;
        return $this;
    }

    public function isPresent(): bool
    {
        return $this->present;
    }

    public function setPresent(bool $present): self
    {
        $this->present = $present;
        return $this;
    }

    public function isBadgeRestitue(): ?bool
    {
        return $this->badgeRestitue;
    }

    public function setBadgeRestitue(?bool $badgeRestitue): self
    {
        $this->badgeRestitue = $badgeRestitue;
        return $this;
    }
}
