<?php

namespace App\Entity;

use App\Repository\SentEmailRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SentEmailRepository::class)]
#[ORM\Table(name: 'sent_email')]
class SentEmail
{
    public const TEMPLATE_PRO = 'pro';
    public const TEMPLATE_TWV = 'twv';
    public const TEMPLATE_NOTE_SERVICE = 'note_service';
    public const TEMPLATE_CONVOCATION = 'convocation';
    public const TEMPLATE_REUNION = 'reunion';

    public const TEMPLATES = [
        self::TEMPLATE_PRO => 'Professionnel',
        self::TEMPLATE_TWV => 'TWV Security',
        self::TEMPLATE_NOTE_SERVICE => 'Note de service',
        self::TEMPLATE_CONVOCATION => 'Convocation',
        self::TEMPLATE_REUNION => 'Réunion',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $subject = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $content = null;

    #[ORM\Column(type: Types::JSON)]
    private array $recipients = [];

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $attachments = [];

    #[ORM\Column(length: 50)]
    private ?string $template = self::TEMPLATE_PRO;

    #[ORM\Column(length: 20)]
    private ?string $status = 'sent';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $sentBy = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $recipientCount = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $successCount = 0;

    #[ORM\Column(type: Types::INTEGER)]
    private int $failCount = 0;

    public function __construct()
    {
        $this->sentAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubject(): ?string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): static
    {
        $this->subject = $subject;
        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;
        return $this;
    }

    public function getRecipients(): array
    {
        return $this->recipients;
    }

    public function setRecipients(array $recipients): static
    {
        $this->recipients = $recipients;
        $this->recipientCount = count($recipients);
        return $this;
    }

    public function getAttachments(): ?array
    {
        return $this->attachments;
    }

    public function setAttachments(?array $attachments): static
    {
        $this->attachments = $attachments;
        return $this;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function setTemplate(string $template): static
    {
        $this->template = $template;
        return $this;
    }

    public function getTemplateName(): string
    {
        return self::TEMPLATES[$this->template] ?? $this->template;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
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

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function setSentAt(\DateTimeImmutable $sentAt): static
    {
        $this->sentAt = $sentAt;
        return $this;
    }

    public function getSentBy(): ?User
    {
        return $this->sentBy;
    }

    public function setSentBy(?User $sentBy): static
    {
        $this->sentBy = $sentBy;
        return $this;
    }

    public function getRecipientCount(): int
    {
        return $this->recipientCount;
    }

    public function setRecipientCount(int $recipientCount): static
    {
        $this->recipientCount = $recipientCount;
        return $this;
    }

    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    public function setSuccessCount(int $successCount): static
    {
        $this->successCount = $successCount;
        return $this;
    }

    public function getFailCount(): int
    {
        return $this->failCount;
    }

    public function setFailCount(int $failCount): static
    {
        $this->failCount = $failCount;
        return $this;
    }

    public function getRecipientsAsString(): string
    {
        return implode(', ', $this->recipients);
    }

    public function hasAttachments(): bool
    {
        return !empty($this->attachments);
    }

    public function getAttachmentCount(): int
    {
        return count($this->attachments ?? []);
    }
}
