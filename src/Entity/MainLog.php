<?php

namespace App\Entity;

use App\Repository\MainLogRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MainLogRepository::class)]
#[ORM\Table(name: 'main_log')]
#[ORM\Index(columns: ['shift_start_at'], name: 'idx_mainlog_shift_start')]
#[ORM\Index(columns: ['is_closed'], name: 'idx_mainlog_is_closed')]
class MainLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Poste
    #[ORM\Column(length: 50)]
    private string $shiftName = '';

    #[ORM\Column(type: 'datetime_immutable', name: 'shift_start_at')]
    private \DateTimeImmutable $shiftStartAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'shift_end_at')]
    private \DateTimeImmutable $shiftEndAt;

    // Création
    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?User $createdBy = null;

    // Clôture
    #[ORM\Column(type: 'boolean', name: 'is_closed')]
    private bool $isClosed = false;

    #[ORM\Column(type: 'datetime_immutable', nullable: true, name: 'closed_at')]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $closedBy = null;

    #[ORM\OneToMany(mappedBy: 'mainLog', targetEntity: MainLogEntry::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $entries;

    public function __construct()
    {
        $this->entries = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getShiftName(): string { return $this->shiftName; }
    public function setShiftName(string $shiftName): self { $this->shiftName = $shiftName; return $this; }

    public function getShiftStartAt(): \DateTimeImmutable { return $this->shiftStartAt; }
    public function setShiftStartAt(\DateTimeImmutable $dt): self { $this->shiftStartAt = $dt; return $this; }

    public function getShiftEndAt(): \DateTimeImmutable { return $this->shiftEndAt; }
    public function setShiftEndAt(\DateTimeImmutable $dt): self { $this->shiftEndAt = $dt; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $dt): self { $this->createdAt = $dt; return $this; }

    public function getCreatedBy(): ?User { return $this->createdBy; }
    public function setCreatedBy(User $u): self { $this->createdBy = $u; return $this; }

    public function isClosed(): bool { return $this->isClosed; }
    public function setIsClosed(bool $v): self { $this->isClosed = $v; return $this; }

    public function getClosedAt(): ?\DateTimeImmutable { return $this->closedAt; }
    public function setClosedAt(?\DateTimeImmutable $dt): self { $this->closedAt = $dt; return $this; }

    public function getClosedBy(): ?User { return $this->closedBy; }
    public function setClosedBy(?User $u): self { $this->closedBy = $u; return $this; }

    /** @return Collection<int, MainLogEntry> */
    public function getEntries(): Collection { return $this->entries; }

    public function addEntry(MainLogEntry $entry): self
    {
        if (!$this->entries->contains($entry)) {
            $this->entries->add($entry);
            $entry->setMainLog($this);
        }
        return $this;
    }

    public function close(User $by): void
    {
        if ($this->isClosed) {
            return;
        }
        $this->isClosed = true;
        $this->closedAt = new \DateTimeImmutable();
        $this->closedBy = $by;
    }
}
