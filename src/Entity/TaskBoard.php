<?php

namespace App\Entity;

use App\Repository\TaskBoardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TaskBoardRepository::class)]
#[ORM\Table(name: 'task_board')]
#[ORM\UniqueConstraint(
    name: 'uniq_board_date_shift',
    columns: ['board_date', 'shift']
)]
class TaskBoard
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Date logique du tableau (jour civil du shift)
     * IMPORTANT : ne jamais la définir implicitement ailleurs que dans la factory/service
     */
    #[ORM\Column(name: 'board_date', type: 'date_immutable')]
    private \DateTimeImmutable $boardDate;

    /**
     * DAY / NIGHT
     */
    #[ORM\Column(length: 10)]
    private string $shift;

    /**
     * Date de sauvegarde finale (clic bouton principal)
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $savedAt = null;

    /**
     * Chemin du PDF généré lors de la sauvegarde
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $pdfPath = null;

    /**
     * Tableau verrouillé après sauvegarde
     */
    #[ORM\Column(type: 'boolean')]
    private bool $locked = false;

    /** @var Collection<int, Tasks> */
    #[ORM\OneToMany(mappedBy: 'board', targetEntity: Tasks::class)]
    private Collection $tasks;

    /**
     * ⚠️ IMPORTANT
     * Le constructeur NE DOIT PAS définir automatiquement la date ou le shift.
     * Cela provoque des créations implicites et donc des doublons (date + shift).
     */
    public function __construct(\DateTimeImmutable $boardDate, string $shift)
    {
        $this->tasks = new ArrayCollection();
        $this->boardDate = $boardDate;
        $this->shift = $shift;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBoardDate(): \DateTimeImmutable
    {
        return $this->boardDate;
    }

    public function setBoardDate(\DateTimeImmutable $boardDate): self
    {
        $this->boardDate = $boardDate;
        return $this;
    }

    public function getShift(): string
    {
        return $this->shift;
    }

    public function setShift(string $shift): self
    {
        $this->shift = $shift;
        return $this;
    }

    public function getSavedAt(): ?\DateTimeImmutable
    {
        return $this->savedAt;
    }

    public function setSavedAt(?\DateTimeImmutable $savedAt): self
    {
        $this->savedAt = $savedAt;
        return $this;
    }

    public function getPdfPath(): ?string
    {
        return $this->pdfPath;
    }

    public function setPdfPath(?string $pdfPath): self
    {
        $this->pdfPath = $pdfPath;
        return $this;
    }

    public function isLocked(): bool
    {
        return $this->locked;
    }

    public function setLocked(bool $locked): self
    {
        $this->locked = $locked;
        return $this;
    }

    /** @return Collection<int, Tasks> */
    public function getTasks(): Collection
    {
        return $this->tasks;
    }
}
