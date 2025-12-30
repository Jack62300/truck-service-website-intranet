<?php

namespace App\Entity;

use App\Repository\IncidentPhotoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: IncidentPhotoRepository::class)]
#[ORM\Table(name: 'incident_photo')]
class IncidentPhoto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: IncidentReport::class, inversedBy: 'photos')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?IncidentReport $report = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private string $filename = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $originalName = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getReport(): ?IncidentReport { return $this->report; }
    public function setReport(?IncidentReport $report): self { $this->report = $report; return $this; }

    public function getFilename(): string { return $this->filename; }
    public function setFilename(string $filename): self { $this->filename = $filename; return $this; }

    public function getOriginalName(): ?string { return $this->originalName; }
    public function setOriginalName(?string $originalName): self { $this->originalName = $originalName; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
