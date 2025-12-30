<?php

namespace App\Entity;

use App\Repository\IncidentReportRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: IncidentReportRepository::class)]
#[ORM\Table(name: 'incident_report')]
class IncidentReport
{
    public const TYPE_INTERVENTION = 'intervention';
    public const TYPE_INCIDENT = 'incident';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Signature : auteur (user connecté)
    #[ORM\ManyToOne(targetEntity: \App\Entity\User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?\App\Entity\User $author = null;

    // Autres agents présents
    #[ORM\ManyToMany(targetEntity: \App\Entity\User::class)]
    #[ORM\JoinTable(name: 'incident_report_agents')]
    private Collection $agents;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Choice([self::TYPE_INTERVENTION, self::TYPE_INCIDENT])]
    private string $type = self::TYPE_INCIDENT;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private string $title = '';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Assert\NotNull]
    private \DateTimeImmutable $occurredAt;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $location = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 20)]
    private string $description = '';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $actionsTaken = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $damages = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $injuries = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $vehicleRef = null; // parc / véhicule / immatriculation

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $severity = null; // faible/moyen/élevé, etc.

    #[ORM\Column(type: 'boolean')]
    private bool $isFinalized = true; // dès validation formulaire => true

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(mappedBy: 'report', targetEntity: IncidentPhoto::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $photos;

    public function __construct()
    {
        $this->agents = new ArrayCollection();
        $this->photos = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->occurredAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getAuthor(): ?\App\Entity\User { return $this->author; }
    public function setAuthor(\App\Entity\User $author): self { $this->author = $author; return $this; }

    /** @return Collection<int, \App\Entity\User> */
    public function getAgents(): Collection { return $this->agents; }
    public function addAgent(\App\Entity\User $user): self
    {
        if (!$this->agents->contains($user)) $this->agents->add($user);
        return $this;
    }
    public function removeAgent(\App\Entity\User $user): self
    {
        $this->agents->removeElement($user);
        return $this;
    }

    public function getType(): string { return $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }

    public function getOccurredAt(): \DateTimeImmutable { return $this->occurredAt; }
    public function setOccurredAt(\DateTimeImmutable $occurredAt): self { $this->occurredAt = $occurredAt; return $this; }

    public function getLocation(): ?string { return $this->location; }
    public function setLocation(?string $location): self { $this->location = $location; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }

    public function getActionsTaken(): ?string { return $this->actionsTaken; }
    public function setActionsTaken(?string $actionsTaken): self { $this->actionsTaken = $actionsTaken; return $this; }

    public function getDamages(): ?string { return $this->damages; }
    public function setDamages(?string $damages): self { $this->damages = $damages; return $this; }

    public function getInjuries(): ?string { return $this->injuries; }
    public function setInjuries(?string $injuries): self { $this->injuries = $injuries; return $this; }

    public function getVehicleRef(): ?string { return $this->vehicleRef; }
    public function setVehicleRef(?string $vehicleRef): self { $this->vehicleRef = $vehicleRef; return $this; }

    public function getSeverity(): ?string { return $this->severity; }
    public function setSeverity(?string $severity): self { $this->severity = $severity; return $this; }

    public function isFinalized(): bool { return $this->isFinalized; }
    public function setIsFinalized(bool $isFinalized): self { $this->isFinalized = $isFinalized; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    /** @return Collection<int, IncidentPhoto> */
    public function getPhotos(): Collection { return $this->photos; }
    public function addPhoto(IncidentPhoto $photo): self
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setReport($this);
        }
        return $this;
    }
    public function removePhoto(IncidentPhoto $photo): self
    {
        if ($this->photos->removeElement($photo)) {
            if ($photo->getReport() === $this) $photo->setReport(null);
        }
        return $this;
    }

    public function getAuthorFullName(): string
    {
        // basé sur TON entité User (prenom/nom)
        return trim(($this->author?->getPrenom() ?? '').' '.($this->author?->getNom() ?? ''));
    }
}
