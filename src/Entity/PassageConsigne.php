<?php

namespace App\Entity;

use App\Repository\PassageConsigneRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PassageConsigneRepository::class)]
#[ORM\Table(name: 'passage_consigne')]
#[ORM\Index(columns: ['sector'], name: 'idx_passage_consigne_sector')]
#[ORM\Index(columns: ['created_at'], name: 'idx_passage_consigne_created')]
class PassageConsigne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne peut pas dépasser {{ limit }} caractères')]
    private string $titre;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'La description est obligatoire')]
    private string $description;

    #[ORM\Column(type: 'json', nullable: true)]
    private array $photos = [];

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    #[ORM\Column(length: 50, options: ['default' => 'exploitation'])]
    #[Assert\NotBlank(message: 'Le secteur est obligatoire')]
    #[Assert\Choice(choices: [User::SECTOR_EXPLOITATION, User::SECTOR_SECURITE], message: 'Secteur invalide')]
    private string $sector = 'exploitation';

    /** @var Collection<int, ConsigneValidation> */
    #[ORM\OneToMany(mappedBy: 'consigne', targetEntity: ConsigneValidation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $validations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->photos = [];
        $this->validations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = $titre;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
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

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $user): self
    {
        $this->createdBy = $user;
        return $this;
    }

    public function getSector(): string
    {
        return $this->sector;
    }

    public function setSector(string $sector): self
    {
        $this->sector = $sector;
        return $this;
    }

    /** @return Collection<int, ConsigneValidation> */
    public function getValidations(): Collection
    {
        return $this->validations;
    }

    public function addValidation(ConsigneValidation $validation): self
    {
        if (!$this->validations->contains($validation)) {
            $this->validations->add($validation);
            $validation->setConsigne($this);
        }
        return $this;
    }

    public function removeValidation(ConsigneValidation $validation): self
    {
        if ($this->validations->removeElement($validation)) {
            if ($validation->getConsigne() === $this) {
                $validation->setConsigne(null);
            }
        }
        return $this;
    }

    /**
     * Vérifie si un utilisateur a validé cette consigne
     */
    public function isValidatedBy(User $user): bool
    {
        foreach ($this->validations as $validation) {
            if ($validation->getUser() === $user) {
                return true;
            }
        }
        return false;
    }
}
