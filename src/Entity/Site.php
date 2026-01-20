<?php

namespace App\Entity;

use App\Repository\SiteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SiteRepository::class)]
#[ORM\Table(name: 'site')]
#[ORM\HasLifecycleCallbacks]
class Site
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom du site est obligatoire')]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\ManyToOne(targetEntity: Client::class, inversedBy: 'sites')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le client est obligatoire')]
    private ?Client $client = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $postalCode = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $contactName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Email(message: 'L\'email n\'est pas valide')]
    private ?string $contactEmail = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $contactPhone = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\OneToMany(targetEntity: BonIntervention::class, mappedBy: 'site', cascade: ['persist'], orphanRemoval: false)]
    private Collection $bonsIntervention;

    #[ORM\OneToMany(targetEntity: SitePhoto::class, mappedBy: 'site', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'createdAt' => 'DESC'])]
    private Collection $photos;

    #[ORM\OneToMany(targetEntity: SiteKey::class, mappedBy: 'site', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $siteKeys;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->bonsIntervention = new ArrayCollection();
        $this->photos = new ArrayCollection();
        $this->siteKeys = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getClient(): ?Client
    {
        return $this->client;
    }

    public function setClient(?Client $client): static
    {
        $this->client = $client;
        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;
        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;
        return $this;
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): static
    {
        $this->postalCode = $postalCode;
        return $this;
    }

    public function getContactName(): ?string
    {
        return $this->contactName;
    }

    public function setContactName(?string $contactName): static
    {
        $this->contactName = $contactName;
        return $this;
    }

    public function getContactEmail(): ?string
    {
        return $this->contactEmail;
    }

    public function setContactEmail(?string $contactEmail): static
    {
        $this->contactEmail = $contactEmail;
        return $this;
    }

    public function getContactPhone(): ?string
    {
        return $this->contactPhone;
    }

    public function setContactPhone(?string $contactPhone): static
    {
        $this->contactPhone = $contactPhone;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /**
     * @return Collection<int, BonIntervention>
     */
    public function getBonsIntervention(): Collection
    {
        return $this->bonsIntervention;
    }

    public function addBonIntervention(BonIntervention $bonIntervention): static
    {
        if (!$this->bonsIntervention->contains($bonIntervention)) {
            $this->bonsIntervention->add($bonIntervention);
            $bonIntervention->setSite($this);
        }
        return $this;
    }

    public function removeBonIntervention(BonIntervention $bonIntervention): static
    {
        if ($this->bonsIntervention->removeElement($bonIntervention)) {
            if ($bonIntervention->getSite() === $this) {
                $bonIntervention->setSite(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, SitePhoto>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(SitePhoto $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setSite($this);
        }
        return $this;
    }

    public function removePhoto(SitePhoto $photo): static
    {
        if ($this->photos->removeElement($photo)) {
            if ($photo->getSite() === $this) {
                $photo->setSite(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, SiteKey>
     */
    public function getSiteKeys(): Collection
    {
        return $this->siteKeys;
    }

    public function addSiteKey(SiteKey $siteKey): static
    {
        if (!$this->siteKeys->contains($siteKey)) {
            $this->siteKeys->add($siteKey);
            $siteKey->setSite($this);
        }
        return $this;
    }

    public function removeSiteKey(SiteKey $siteKey): static
    {
        if ($this->siteKeys->removeElement($siteKey)) {
            if ($siteKey->getSite() === $this) {
                $siteKey->setSite(null);
            }
        }
        return $this;
    }

    /**
     * Get full address string
     */
    public function getFullAddress(): string
    {
        $parts = array_filter([
            $this->address,
            trim(($this->postalCode ?? '') . ' ' . ($this->city ?? '')),
        ]);
        return implode(', ', $parts);
    }

    /**
     * Get client type label
     */
    public function getClientTypeLabel(): string
    {
        return $this->client?->getTypeLabel() ?? '';
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }
}
