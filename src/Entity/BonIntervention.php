<?php

namespace App\Entity;

use App\Repository\BonInterventionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BonInterventionRepository::class)]
#[ORM\Table(name: 'bon_intervention')]
#[ORM\Index(columns: ['status'], name: 'idx_bon_intervention_status')]
#[ORM\Index(columns: ['date'], name: 'idx_bon_intervention_date')]
#[ORM\Index(columns: ['site_id', 'status'], name: 'idx_bon_intervention_site_status')]
#[ORM\HasLifecycleCallbacks]
class BonIntervention
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_SENT = 'sent';

    public const STATUSES = [
        'Brouillon' => self::STATUS_DRAFT,
        'Terminé' => self::STATUS_COMPLETED,
        'Envoyé' => self::STATUS_SENT,
    ];

    public const TYPE_RONDE = 'ronde';
    public const TYPE_LEVEE_DOUTE = 'levee_doute';
    public const TYPE_ALARME = 'alarme';
    public const TYPE_OUVERTURE_FERMETURE = 'ouverture_fermeture';
    public const TYPE_GARDIENNAGE = 'gardiennage';
    public const TYPE_CONTROLE_ACCES = 'controle_acces';
    public const TYPE_INCIDENT = 'incident';
    public const TYPE_AUTRE = 'autre';

    public const TYPES = [
        'Ronde de surveillance' => self::TYPE_RONDE,
        'Levée de doute' => self::TYPE_LEVEE_DOUTE,
        'Intervention alarme' => self::TYPE_ALARME,
        'Ouverture / Fermeture' => self::TYPE_OUVERTURE_FERMETURE,
        'Gardiennage' => self::TYPE_GARDIENNAGE,
        'Contrôle d\'accès' => self::TYPE_CONTROLE_ACCES,
        'Gestion incident' => self::TYPE_INCIDENT,
        'Autre' => self::TYPE_AUTRE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $reference = null;

    #[ORM\ManyToOne(targetEntity: Site::class, inversedBy: 'bonsIntervention')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le site est obligatoire')]
    private ?Site $site = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'L\'agent est obligatoire')]
    private ?User $agent = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull(message: 'La date est obligatoire')]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(type: Types::TIME_MUTABLE)]
    #[Assert\NotNull(message: 'L\'heure de début est obligatoire')]
    private ?\DateTimeInterface $timeStart = null;

    #[ORM\Column(type: Types::TIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $timeEnd = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Le type d\'intervention est obligatoire')]
    #[Assert\Choice(choices: [
        self::TYPE_RONDE, self::TYPE_LEVEE_DOUTE, self::TYPE_ALARME,
        self::TYPE_OUVERTURE_FERMETURE, self::TYPE_GARDIENNAGE,
        self::TYPE_CONTROLE_ACCES, self::TYPE_INCIDENT, self::TYPE_AUTRE
    ], message: 'Type d\'intervention invalide')]
    private ?string $interventionType = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description est obligatoire')]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $materialsUsed = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $observations = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $clientSignature = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $clientSignerName = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La signature de l\'agent est obligatoire')]
    private ?string $agentSignature = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Email(message: 'L\'email n\'est pas valide')]
    private ?string $recipientEmail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $ccEmails = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::STATUS_DRAFT, self::STATUS_COMPLETED, self::STATUS_SENT], message: 'Statut invalide')]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pdfFilename = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->date = new \DateTime();
        $this->timeStart = new \DateTime();
    }

    #[ORM\PrePersist]
    public function prePersist(): void
    {
        if ($this->reference === null) {
            $this->reference = $this->generateReference();
        }
    }

    #[ORM\PreUpdate]
    public function preUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    private function generateReference(): string
    {
        return 'BI-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 4));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;
        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(?Site $site): static
    {
        $this->site = $site;
        return $this;
    }

    public function getAgent(): ?User
    {
        return $this->agent;
    }

    public function setAgent(?User $agent): static
    {
        $this->agent = $agent;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;
        return $this;
    }

    public function getTimeStart(): ?\DateTimeInterface
    {
        return $this->timeStart;
    }

    public function setTimeStart(\DateTimeInterface $timeStart): static
    {
        $this->timeStart = $timeStart;
        return $this;
    }

    public function getTimeEnd(): ?\DateTimeInterface
    {
        return $this->timeEnd;
    }

    public function setTimeEnd(?\DateTimeInterface $timeEnd): static
    {
        $this->timeEnd = $timeEnd;
        return $this;
    }

    public function getInterventionType(): ?string
    {
        return $this->interventionType;
    }

    public function setInterventionType(string $interventionType): static
    {
        $this->interventionType = $interventionType;
        return $this;
    }

    public function getInterventionTypeLabel(): string
    {
        $labels = array_flip(self::TYPES);
        return $labels[$this->interventionType] ?? $this->interventionType;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getMaterialsUsed(): ?string
    {
        return $this->materialsUsed;
    }

    public function setMaterialsUsed(?string $materialsUsed): static
    {
        $this->materialsUsed = $materialsUsed;
        return $this;
    }

    public function getObservations(): ?string
    {
        return $this->observations;
    }

    public function setObservations(?string $observations): static
    {
        $this->observations = $observations;
        return $this;
    }

    public function getClientSignature(): ?string
    {
        return $this->clientSignature;
    }

    public function setClientSignature(?string $clientSignature): static
    {
        $this->clientSignature = $clientSignature;
        return $this;
    }

    public function getClientSignerName(): ?string
    {
        return $this->clientSignerName;
    }

    public function setClientSignerName(?string $clientSignerName): static
    {
        $this->clientSignerName = $clientSignerName;
        return $this;
    }

    public function getAgentSignature(): ?string
    {
        return $this->agentSignature;
    }

    public function setAgentSignature(string $agentSignature): static
    {
        $this->agentSignature = $agentSignature;
        return $this;
    }

    public function getRecipientEmail(): ?string
    {
        return $this->recipientEmail;
    }

    public function setRecipientEmail(?string $recipientEmail): static
    {
        $this->recipientEmail = $recipientEmail;
        return $this;
    }

    public function getCcEmails(): ?string
    {
        return $this->ccEmails;
    }

    public function setCcEmails(?string $ccEmails): static
    {
        $this->ccEmails = $ccEmails;
        return $this;
    }

    /**
     * @return string[]
     */
    public function getCcEmailsArray(): array
    {
        if (empty($this->ccEmails)) {
            return [];
        }
        return array_filter(array_map('trim', explode(',', $this->ccEmails)));
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getStatusLabel(): string
    {
        $labels = array_flip(self::STATUSES);
        return $labels[$this->status] ?? $this->status;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function setSentAt(?\DateTimeImmutable $sentAt): static
    {
        $this->sentAt = $sentAt;
        return $this;
    }

    public function getPdfFilename(): ?string
    {
        return $this->pdfFilename;
    }

    public function setPdfFilename(?string $pdfFilename): static
    {
        $this->pdfFilename = $pdfFilename;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;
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
     * Get duration in minutes
     */
    public function getDurationMinutes(): ?int
    {
        if ($this->timeStart === null || $this->timeEnd === null) {
            return null;
        }

        $start = $this->timeStart->getTimestamp();
        $end = $this->timeEnd->getTimestamp();

        return (int) round(($end - $start) / 60);
    }

    /**
     * Get formatted duration
     */
    public function getFormattedDuration(): string
    {
        $minutes = $this->getDurationMinutes();
        if ($minutes === null) {
            return '-';
        }

        $hours = (int) floor($minutes / 60);
        $mins = $minutes % 60;

        if ($hours > 0) {
            return sprintf('%dh%02d', $hours, $mins);
        }
        return sprintf('%d min', $mins);
    }

    public function __toString(): string
    {
        return $this->reference ?? 'Nouveau bon';
    }
}
