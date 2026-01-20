<?php

namespace App\Entity;

use App\Repository\ConsumableLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConsumableLogRepository::class)]
#[ORM\Table(name: 'consumable_logs')]
#[ORM\Index(columns: ['created_at'], name: 'idx_consumable_log_created')]
#[ORM\Index(columns: ['consumable_id', 'action'], name: 'idx_consumable_log_consumable_action')]
class ConsumableLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'logs')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Consumable $consumable = null;

    #[ORM\Column(length: 50)]
    private ?string $action = null; // 'usage', 'restock', 'adjustment'

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $quantity = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $stockBefore = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $stockAfter = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $note = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $author = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getConsumable(): ?Consumable
    {
        return $this->consumable;
    }

    public function setConsumable(?Consumable $consumable): static
    {
        $this->consumable = $consumable;
        return $this;
    }

    public function getAction(): ?string
    {
        return $this->action;
    }

    public function setAction(string $action): static
    {
        $this->action = $action;
        return $this;
    }

    public function getQuantity(): ?string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): static
    {
        $this->quantity = $quantity;
        return $this;
    }

    public function getStockBefore(): ?string
    {
        return $this->stockBefore;
    }

    public function setStockBefore(string $stockBefore): static
    {
        $this->stockBefore = $stockBefore;
        return $this;
    }

    public function getStockAfter(): ?string
    {
        return $this->stockAfter;
    }

    public function setStockAfter(string $stockAfter): static
    {
        $this->stockAfter = $stockAfter;
        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;
        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;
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

    /**
     * Retourne le label de l'action en français
     */
    public function getActionLabel(): string
    {
        return match ($this->action) {
            'usage' => 'Utilisation',
            'restock' => 'Réapprovisionnement',
            'adjustment' => 'Ajustement',
            default => $this->action,
        };
    }

    /**
     * Retourne le nom complet de l'auteur
     */
    public function getAuthorFullName(): string
    {
        return $this->author ?
            $this->author->getPrenom() . ' ' . $this->author->getNom() :
            'Inconnu';
    }
}
