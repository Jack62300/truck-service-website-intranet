<?php

namespace App\Entity;

use App\Repository\PlanningShiftRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlanningShiftRepository::class)]
#[ORM\Index(columns: ['start_at'])]
#[ORM\Index(columns: ['end_at'])]
#[ORM\Index(columns: ['site'])]
#[ORM\Index(columns: ['poste'])]
#[ORM\Index(columns: ['statut'])]
class PlanningShift
{
    public const STATUT_PREVU = 'prevu';
    public const STATUT_CONFIRME = 'confirme';
    public const STATUT_ANNULE = 'annule';

    public const STATUTS = [
        self::STATUT_PREVU,
        self::STATUT_CONFIRME,
        self::STATUT_ANNULE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotNull]
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $agent = null;

    #[Assert\NotNull]
    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $startAt = null;

    #[Assert\NotNull]
    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $endAt = null;

    #[Assert\NotBlank]
    #[ORM\Column(length: 100)]
    private string $site = '';

    #[Assert\NotBlank]
    #[ORM\Column(length: 100)]
    private string $poste = '';

    #[Assert\Choice(choices: self::STATUTS)]
    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_PREVU;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $commentaire = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getAgent(): ?User { return $this->agent; }
    public function setAgent(User $agent): self { $this->agent = $agent; return $this; }

    public function getStartAt(): ?\DateTimeImmutable { return $this->startAt; }
    public function setStartAt(\DateTimeImmutable $startAt): self { $this->startAt = $startAt; return $this; }

    public function getEndAt(): ?\DateTimeImmutable { return $this->endAt; }
    public function setEndAt(\DateTimeImmutable $endAt): self { $this->endAt = $endAt; return $this; }

    public function getSite(): string { return $this->site; }
    public function setSite(string $site): self { $this->site = $site; return $this; }

    public function getPoste(): string { return $this->poste; }
    public function setPoste(string $poste): self { $this->poste = $poste; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): self { $this->statut = $statut; return $this; }

    public function getCommentaire(): ?string { return $this->commentaire; }
    public function setCommentaire(?string $commentaire): self { $this->commentaire = $commentaire; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }

    public function isValidRange(): bool
    {
        return $this->startAt !== null && $this->endAt !== null && $this->endAt > $this->startAt;
    }
}
