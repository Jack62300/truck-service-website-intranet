<?php

namespace App\Entity;

use App\Repository\AccountingEntryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ligne du cahier de comptabilité
 *
 * RÈGLES MÉTIER:
 * - Numérotation automatique et séquentielle
 * - Impossibilité de supprimer (soft delete uniquement)
 * - Trace complète de toutes les modifications
 */
#[ORM\Entity(repositoryClass: AccountingEntryRepository::class)]
#[ORM\Table(name: 'accounting_entries')]
#[ORM\Index(columns: ['entry_date'], name: 'idx_accounting_entry_date')]
#[ORM\Index(columns: ['entry_number'], name: 'idx_accounting_entry_number')]
#[ORM\Index(columns: ['type'], name: 'idx_accounting_entry_type')]
class AccountingEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Numéro d'écriture (auto-incrémenté, unique, séquentiel)
     * Format: YYYYXXXX (année + numéro séquentiel)
     */
    #[ORM\Column(unique: true)]
    private int $entryNumber;

    /**
     * Date de l'opération
     */
    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $entryDate;

    /**
     * Libellé de l'opération
     */
    #[ORM\Column(length: 255)]
    private string $label;

    /**
     * Montant (toujours positif, le type détermine le signe)
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $amount;

    /**
     * Type d'opération: recette ou dépense
     */
    #[ORM\Column(length: 20)]
    private string $type; // 'recette' ou 'depense'

    /**
     * Mode de paiement
     */
    #[ORM\Column(length: 50)]
    private string $paymentMethod; // 'especes', 'carte', 'cheque', 'virement', 'autre'

    /**
     * Catégorie optionnelle
     */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $category = null;

    /**
     * Notes complémentaires
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    // ========================================
    // SOFT DELETE (pas de suppression réelle)
    // ========================================

    /**
     * Ligne annulée (soft delete)
     * Si true, la ligne apparaît barrée/grisée mais reste visible
     */
    #[ORM\Column]
    private bool $isCancelled = false;

    /**
     * Date d'annulation
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    /**
     * Utilisateur ayant annulé l'écriture
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $cancelledBy = null;

    /**
     * Raison de l'annulation
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $cancellationReason = null;

    // ========================================
    // MÉTADONNÉES
    // ========================================

    /**
     * Utilisateur ayant créé l'écriture
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private User $createdBy;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * Date de dernière modification
     */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Utilisateur ayant modifié l'écriture
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $updatedBy = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->entryDate = new \DateTimeImmutable();
    }

    // ========================================
    // HELPER METHODS
    // ========================================

    /**
     * Annule cette écriture (soft delete)
     */
    public function cancel(User $user, string $reason): void
    {
        $this->isCancelled = true;
        $this->cancelledAt = new \DateTimeImmutable();
        $this->cancelledBy = $user;
        $this->cancellationReason = $reason;
    }

    /**
     * Retourne le montant avec signe (+ pour recette, - pour dépense)
     */
    public function getSignedAmount(): float
    {
        $amount = (float)$this->amount;
        return $this->type === 'depense' ? -$amount : $amount;
    }

    /**
     * Retourne le libellé formaté pour export
     */
    public function getFormattedLabel(): string
    {
        $label = $this->label;
        if ($this->isCancelled) {
            $label = '[ANNULÉE] ' . $label;
        }
        return $label;
    }

    // ========================================
    // GETTERS & SETTERS
    // ========================================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEntryNumber(): int
    {
        return $this->entryNumber;
    }

    public function setEntryNumber(int $entryNumber): self
    {
        $this->entryNumber = $entryNumber;
        return $this;
    }

    public function getEntryDate(): \DateTimeImmutable
    {
        return $this->entryDate;
    }

    public function setEntryDate(\DateTimeImmutable $entryDate): self
    {
        $this->entryDate = $entryDate;
        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;
        return $this;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        if (!in_array($type, ['recette', 'depense'])) {
            throw new \InvalidArgumentException('Le type doit être "recette" ou "depense"');
        }
        $this->type = $type;
        return $this;
    }

    public function getPaymentMethod(): string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(string $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;
        return $this;
    }

    public function isCancelled(): bool
    {
        return $this->isCancelled;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function getCancelledBy(): ?User
    {
        return $this->cancelledBy;
    }

    public function getCancellationReason(): ?string
    {
        return $this->cancellationReason;
    }

    public function getCreatedBy(): User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(User $createdBy): self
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

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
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
     * Retourne le label du type d'opération
     */
    public function getTypeLabel(): string
    {
        return $this->type === 'recette' ? 'Recette' : 'Dépense';
    }

    /**
     * Retourne la classe CSS selon le type
     */
    public function getTypeCssClass(): string
    {
        return $this->type === 'recette' ? 'success' : 'danger';
    }

    /**
     * Retourne le label du mode de paiement
     */
    public function getPaymentMethodLabel(): string
    {
        return match($this->paymentMethod) {
            'especes' => 'Espèces',
            'carte' => 'Carte bancaire',
            'cheque' => 'Chèque',
            'virement' => 'Virement',
            'autre' => 'Autre',
            default => $this->paymentMethod,
        };
    }
}
