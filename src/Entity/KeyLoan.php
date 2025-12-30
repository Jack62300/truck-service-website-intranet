<?php

namespace App\Entity;

use App\Repository\KeyLoanRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: KeyLoanRepository::class)]
#[ORM\Table(name: 'key_loan')]
class KeyLoan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Key::class, inversedBy: 'loans')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Key $keyEntity = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $agent = null;

    #[ORM\Column(length: 255)]
    private string $borrowerName = '';

    #[ORM\Column(length: 100)]
    private string $plateOrService = '';

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $loanedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $returnedAt = null;

    #[ORM\Column(type: 'boolean')]
    private bool $alertSent = false;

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
}
