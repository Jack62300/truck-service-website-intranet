<?php

namespace App\Entity;

use App\Repository\MainLogEntryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MainLogEntryRepository::class)]
#[ORM\Table(name: 'main_log_entry')]
#[ORM\Index(columns: ['created_at'], name: 'idx_mainlogentry_created_at')]
class MainLogEntry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: MainLog::class, inversedBy: 'entries')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?MainLog $mainLog = null;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $author = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 10000)]
    private string $description = '';

    // Si l’entrée vient d’un IncidentReport (auto)
    #[ORM\ManyToOne(targetEntity: IncidentReport::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?IncidentReport $sourceReport = null;

    // Marqueur auto vs manuel
    #[ORM\Column(type: 'boolean')]
    private bool $isAutomatic = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getMainLog(): ?MainLog { return $this->mainLog; }
    public function setMainLog(?MainLog $m): self { $this->mainLog = $m; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $dt): self { $this->createdAt = $dt; return $this; }

    public function getAuthor(): ?User { return $this->author; }
    public function setAuthor(User $u): self { $this->author = $u; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $d): self { $this->description = $d; return $this; }

    public function getSourceReport(): ?IncidentReport { return $this->sourceReport; }
    public function setSourceReport(?IncidentReport $r): self { $this->sourceReport = $r; return $this; }

    public function isAutomatic(): bool { return $this->isAutomatic; }
    public function setIsAutomatic(bool $v): self { $this->isAutomatic = $v; return $this; }
}
