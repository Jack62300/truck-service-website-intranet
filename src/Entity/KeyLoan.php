<?php

namespace App\Entity;

use App\Repository\KeyLoanRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: KeyLoanRepository::class)]
#[ORM\Table(name: 'key_loan')]
#[ORM\Index(columns: ['returned_at'], name: 'idx_key_loan_returned')]
#[ORM\Index(columns: ['loaned_at'], name: 'idx_key_loan_loaned')]
#[ORM\Index(columns: ['key_entity_id', 'returned_at'], name: 'idx_key_loan_key_returned')]
class KeyLoan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Key::class, inversedBy: 'loans')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'La clé est obligatoire')]
    private ?Key $keyEntity = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'L\'agent est obligatoire')]
    private ?User $agent = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom de l\'emprunteur est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères')]
    private string $borrowerName = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La plaque ou le service est obligatoire')]
    #[Assert\Length(max: 100, maxMessage: 'La valeur ne peut pas dépasser {{ limit }} caractères')]
    private string $plateOrService = '';

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $loanedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $returnedAt = null;

    #[ORM\Column(type: 'boolean')]
    private bool $alertSent = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastAlertAt = null;

    public function __construct()
    {
        $this->loanedAt = new \DateTimeImmutable();
    }

    // =========================
    // GETTERS / SETTERS
    // =========================

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKeyEntity(): ?Key
    {
        return $this->keyEntity;
    }

    public function setKeyEntity(Key $key): self
    {
        $this->keyEntity = $key;
        return $this;
    }

    public function getAgent(): ?User
    {
        return $this->agent;
    }

    public function setAgent(User $agent): self
    {
        $this->agent = $agent;
        return $this;
    }

    public function getBorrowerName(): string
    {
        return $this->borrowerName;
    }

    public function setBorrowerName(string $name): self
    {
        $this->borrowerName = $name;
        return $this;
    }

    public function getPlateOrService(): string
    {
        return $this->plateOrService;
    }

    public function setPlateOrService(string $value): self
    {
        $this->plateOrService = $value;
        return $this;
    }

    public function getLoanedAt(): \DateTimeImmutable
    {
        return $this->loanedAt;
    }

    public function getReturnedAt(): ?\DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function setReturnedAt(?\DateTimeImmutable $dt): self
    {
        $this->returnedAt = $dt;
        return $this;
    }

    public function isReturned(): bool
    {
        return $this->returnedAt !== null;
    }

    public function isAlertSent(): bool
    {
        return $this->alertSent;
    }

    public function setAlertSent(bool $sent): self
    {
        $this->alertSent = $sent;
        return $this;
    }

    public function getLastAlertAt(): ?\DateTimeImmutable
    {
        return $this->lastAlertAt;
    }

    public function setLastAlertAt(?\DateTimeImmutable $dt): self
    {
        $this->lastAlertAt = $dt;
        return $this;
    }
}
