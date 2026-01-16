<?php

namespace App\Entity;

use App\Repository\CheckpointScanRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CheckpointScanRepository::class)]
#[ORM\Table(name: 'checkpoint_scan')]
#[ORM\Index(columns: ['round_execution_id'], name: 'idx_checkpoint_scan_execution')]
#[ORM\Index(columns: ['checkpoint_id'], name: 'idx_checkpoint_scan_checkpoint')]
#[ORM\Index(columns: ['scanned_at'], name: 'idx_checkpoint_scan_scanned_at')]
class CheckpointScan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: RoundExecution::class, inversedBy: 'scans')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?RoundExecution $roundExecution = null;

    #[ORM\ManyToOne(targetEntity: Checkpoint::class, inversedBy: 'scans')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Checkpoint $checkpoint = null;

    #[ORM\ManyToOne(targetEntity: RouteCheckpoint::class, inversedBy: 'scans')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?RouteCheckpoint $routeCheckpoint = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $scannedAt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7, nullable: true)]
    private ?string $latitude = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 7, nullable: true)]
    private ?string $longitude = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $accuracy = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isValid = true;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $hasAnomaly = false;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $anomalyDescription = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoFilename = null;

    public function __construct()
    {
        $this->scannedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRoundExecution(): ?RoundExecution
    {
        return $this->roundExecution;
    }

    public function setRoundExecution(?RoundExecution $roundExecution): static
    {
        $this->roundExecution = $roundExecution;

        return $this;
    }

    public function getCheckpoint(): ?Checkpoint
    {
        return $this->checkpoint;
    }

    public function setCheckpoint(?Checkpoint $checkpoint): static
    {
        $this->checkpoint = $checkpoint;

        return $this;
    }

    public function getRouteCheckpoint(): ?RouteCheckpoint
    {
        return $this->routeCheckpoint;
    }

    public function setRouteCheckpoint(?RouteCheckpoint $routeCheckpoint): static
    {
        $this->routeCheckpoint = $routeCheckpoint;

        return $this;
    }

    public function getScannedAt(): ?\DateTimeImmutable
    {
        return $this->scannedAt;
    }

    public function setScannedAt(\DateTimeImmutable $scannedAt): static
    {
        $this->scannedAt = $scannedAt;

        return $this;
    }

    public function getLatitude(): ?string
    {
        return $this->latitude;
    }

    public function setLatitude(?string $latitude): static
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): ?string
    {
        return $this->longitude;
    }

    public function setLongitude(?string $longitude): static
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getAccuracy(): ?int
    {
        return $this->accuracy;
    }

    public function setAccuracy(?int $accuracy): static
    {
        $this->accuracy = $accuracy;

        return $this;
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    public function setIsValid(bool $isValid): static
    {
        $this->isValid = $isValid;

        return $this;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function getCheckpointLabel(): string
    {
        return $this->checkpoint ? $this->checkpoint->getLabel() : 'N/A';
    }

    public function getSequenceOrder(): ?int
    {
        return $this->routeCheckpoint ? $this->routeCheckpoint->getSequenceOrder() : null;
    }

    public function hasAnomaly(): bool
    {
        return $this->hasAnomaly;
    }

    public function setHasAnomaly(bool $hasAnomaly): static
    {
        $this->hasAnomaly = $hasAnomaly;

        return $this;
    }

    public function getAnomalyDescription(): ?string
    {
        return $this->anomalyDescription;
    }

    public function setAnomalyDescription(?string $anomalyDescription): static
    {
        $this->anomalyDescription = $anomalyDescription;

        return $this;
    }

    public function getPhotoFilename(): ?string
    {
        return $this->photoFilename;
    }

    public function setPhotoFilename(?string $photoFilename): static
    {
        $this->photoFilename = $photoFilename;

        return $this;
    }
}
