<?php

namespace App\Entity;

use App\Repository\PlanningShiftRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlanningShiftRepository::class)]
#[ORM\Index(columns: ['start_at'])]
#[ORM\Index(columns: ['end_at'])]
#[ORM\Index(columns: ['site'])]
#[ORM\Index(columns: ['poste'])]
#[ORM\Index(columns: ['statut'])]
#[ORM\HasLifecycleCallbacks]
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

    /**
     * @var Collection<int, User>
     * Support pour plusieurs agents (binôme, trinôme, etc.)
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'planningShifts')]
    #[ORM\JoinTable(name: 'planning_shift_user')]
    private Collection $agents;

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

    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $createdBy = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $updatedBy = null;

    public function __construct()
    {
        $this->agents = new ArrayCollection();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
    }

    public function getId(): ?int { return $this->id; }

    /**
     * @return Collection<int, User>
     */
    public function getAgents(): Collection
    {
        return $this->agents;
    }

    public function addAgent(User $agent): self
    {
        if (!$this->agents->contains($agent)) {
            $this->agents->add($agent);
        }
        return $this;
    }

    public function removeAgent(User $agent): self
    {
        $this->agents->removeElement($agent);
        return $this;
    }

    public function hasAgent(User $agent): bool
    {
        return $this->agents->contains($agent);
    }

    public function getAgentCount(): int
    {
        return $this->agents->count();
    }

    public function getAgentNames(): string
    {
        $names = [];
        foreach ($this->agents as $agent) {
            $names[] = $agent->getPrenom() . ' ' . substr($agent->getNom(), 0, 1) . '.';
        }
        return implode(', ', $names);
    }

    // Backward compatibility: premier agent de la liste
    public function getAgent(): ?User
    {
        return $this->agents->first() ?: null;
    }

    public function setAgent(User $agent): self
    {
        $this->agents->clear();
        $this->agents->add($agent);
        return $this;
    }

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

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?User $updatedBy): self
    {
        $this->updatedBy = $updatedBy;
        return $this;
    }

    /**
     * Calcule la durée du poste en heures
     */
    public function getDurationInHours(): float
    {
        if (!$this->isValidRange()) {
            return 0;
        }

        $diff = $this->startAt->diff($this->endAt);
        return $diff->h + ($diff->i / 60) + ($diff->days * 24);
    }

    /**
     * Retourne une chaîne formatée pour l'affichage
     */
    public function getDisplayName(): string
    {
        return sprintf(
            '%s - %s (%s) [%d agent%s]',
            $this->startAt?->format('d/m H:i'),
            $this->endAt?->format('H:i'),
            $this->poste,
            $this->getAgentCount(),
            $this->getAgentCount() > 1 ? 's' : ''
        );
    }
}
