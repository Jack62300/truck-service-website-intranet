<?php

namespace App\Entity;

use App\Repository\TicketRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TicketRepository::class)]
#[ORM\Table(name: 'ticket', indexes: [
    new ORM\Index(columns: ['status'], name: 'idx_ticket_status'),
    new ORM\Index(columns: ['created_at'], name: 'idx_ticket_created_at'),
    new ORM\Index(columns: ['created_by_id'], name: 'idx_ticket_created_by'),
])]
class Ticket
{
    public const STATUS_NOUVELLE_DEMANDE = 'nouvelle_demande';
    public const STATUS_PRISE_EN_CHARGE = 'prise_en_charge';
    public const STATUS_INFO_COMPLEMENTAIRE = 'info_complementaire';
    public const STATUS_VALIDEE = 'validee';
    public const STATUS_TERMINEE = 'terminee';
    public const STATUS_REFUSEE = 'refusee';

    public const STATUS_LABELS = [
        self::STATUS_NOUVELLE_DEMANDE => 'Nouvelle demande',
        self::STATUS_PRISE_EN_CHARGE => 'Prise en charge',
        self::STATUS_INFO_COMPLEMENTAIRE => 'Info. complémentaire',
        self::STATUS_VALIDEE => 'Validée',
        self::STATUS_TERMINEE => 'Terminée',
        self::STATUS_REFUSEE => 'Refusée',
    ];

    public const STATUS_COLORS = [
        self::STATUS_NOUVELLE_DEMANDE => '#3b82f6',
        self::STATUS_PRISE_EN_CHARGE => '#f59e0b',
        self::STATUS_INFO_COMPLEMENTAIRE => '#8b5cf6',
        self::STATUS_VALIDEE => '#10b981',
        self::STATUS_TERMINEE => '#6b7280',
        self::STATUS_REFUSEE => '#ef4444',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $subject = '';

    #[ORM\Column(type: 'text')]
    private string $description = '';

    #[ORM\Column(length: 50)]
    private string $status = self::STATUS_NOUVELLE_DEMANDE;

    #[ORM\ManyToOne(targetEntity: TicketCategory::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?TicketCategory $category = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, TicketMessage> */
    #[ORM\OneToMany(targetEntity: TicketMessage::class, mappedBy: 'ticket', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $messages;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->messages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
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

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        $this->updatedAt = new \DateTimeImmutable();
        return $this;
    }

    public function getStatusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? '#6b7280';
    }

    public function getCategory(): ?TicketCategory
    {
        return $this->category;
    }

    public function setCategory(?TicketCategory $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return Collection<int, TicketMessage> */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(TicketMessage $message): self
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setTicket($this);
        }
        return $this;
    }
}
