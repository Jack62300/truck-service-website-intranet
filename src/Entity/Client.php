<?php

namespace App\Entity;

use App\Repository\ClientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ClientRepository::class)]
#[ORM\Table(name: 'client')]
#[ORM\Index(columns: ['type'], name: 'idx_client_type')]
#[ORM\Index(columns: ['is_active'], name: 'idx_client_active')]
#[ORM\HasLifecycleCallbacks]
class Client
{
    public const TYPE_CLIENT = 'client';
    public const TYPE_TELESURVEILLANCE = 'telesurveillance';

    public const TYPES = [
        'Client' => self::TYPE_CLIENT,
        'Télésurveillance' => self::TYPE_TELESURVEILLANCE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom du client est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères')]
    private string $name = '';

    #[ORM\Column(length: 50)]
    #[Assert\Choice(choices: [self::TYPE_CLIENT, self::TYPE_TELESURVEILLANCE], message: 'Type de client invalide')]
    private string $type = self::TYPE_CLIENT;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $contactName = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Email(message: 'L\'email de contact n\'est pas valide')]
    private ?string $contactEmail = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $contactPhone = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @var Collection<int, Site>
     */
    #[ORM\OneToMany(mappedBy: 'client', targetEntity: Site::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $sites;

    /**
     * @var Collection<int, ClientPhoto>
     */
    #[ORM\OneToMany(mappedBy: 'client', targetEntity: ClientPhoto::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC', 'createdAt' => 'DESC'])]
    private Collection $photos;

    public function __construct()
    {
        $this->sites = new ArrayCollection();
        $this->photos = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getTypeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_TELESURVEILLANCE => 'Télésurveillance',
            default => 'Client',
        };
    }

    public function isTelesurveillance(): bool
    {
        return $this->type === self::TYPE_TELESURVEILLANCE;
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

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;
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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, Site>
     */
    public function getSites(): Collection
    {
        return $this->sites;
    }

    public function addSite(Site $site): static
    {
        if (!$this->sites->contains($site)) {
            $this->sites->add($site);
            $site->setClient($this);
        }
        return $this;
    }

    public function removeSite(Site $site): static
    {
        if ($this->sites->removeElement($site)) {
            if ($site->getClient() === $this) {
                $site->setClient(null);
            }
        }
        return $this;
    }

    public function getActiveSitesCount(): int
    {
        return $this->sites->filter(fn(Site $site) => $site->isActive())->count();
    }

    /**
     * @return Collection<int, ClientPhoto>
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    public function addPhoto(ClientPhoto $photo): static
    {
        if (!$this->photos->contains($photo)) {
            $this->photos->add($photo);
            $photo->setClient($this);
        }
        return $this;
    }

    public function removePhoto(ClientPhoto $photo): static
    {
        if ($this->photos->removeElement($photo)) {
            if ($photo->getClient() === $this) {
                $photo->setClient(null);
            }
        }
        return $this;
    }

    public function getPhotosCount(): int
    {
        return $this->photos->count();
    }

    public function canAddPhotos(): bool
    {
        return $this->photos->count() < 20;
    }
}
