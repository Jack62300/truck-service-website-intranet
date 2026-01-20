<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\KeyRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: KeyRepository::class)]
#[ORM\Table(name: '`key`')]
#[UniqueEntity(fields: ['number'], message: 'Ce numéro de clé existe déjà.')]
class Key
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    private string $number = '';

    #[ORM\Column(length: 255)]
    private string $description = '';

    #[ORM\Column(type: 'boolean')]
    private bool $isAvailable = true;

    #[ORM\OneToMany(mappedBy: 'keyEntity', targetEntity: KeyLoan::class)]
    private Collection $loans;

    public function __construct()
    {
        $this->loans = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNumber(): string { return $this->number; }
    public function setNumber(string $number): self { $this->number = $number; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }

    public function isAvailable(): bool { return $this->isAvailable; }
    public function setIsAvailable(bool $available): self { $this->isAvailable = $available; return $this; }

    /** @return Collection<int, KeyLoan> */
    public function getLoans(): Collection
    {
        return $this->loans;
    }

    /**
     * Retourne le prêt actif (non retourné) s'il existe
     */
    public function getActiveLoan(): ?KeyLoan
    {
        foreach ($this->loans as $loan) {
            if ($loan->getReturnedAt() === null) {
                return $loan;
            }
        }
        return null;
    }

    /**
     * Vérifie si la clé est actuellement prêtée
     */
    public function isLoaned(): bool
    {
        return $this->getActiveLoan() !== null;
    }
}
