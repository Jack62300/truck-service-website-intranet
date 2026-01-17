<?php

namespace App\Entity;

use App\Repository\ConsigneValidationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConsigneValidationRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_user_consigne', columns: ['user_id', 'consigne_id'])]
class ConsigneValidation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: PassageConsigne::class, inversedBy: 'validations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?PassageConsigne $consigne = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $validatedAt;

    public function __construct()
    {
        $this->validatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getConsigne(): ?PassageConsigne
    {
        return $this->consigne;
    }

    public function setConsigne(?PassageConsigne $consigne): self
    {
        $this->consigne = $consigne;
        return $this;
    }

    public function getValidatedAt(): \DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(\DateTimeImmutable $validatedAt): self
    {
        $this->validatedAt = $validatedAt;
        return $this;
    }
}
