<?php

namespace App\Entity;

use App\Repository\UserRepository;
use App\Entity\Fonction;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Annotation\Ignore;
use Symfony\Component\Validator\Constraints as Assert;
use Vich\UploaderBundle\Mapping\Attribute as Vich;
use Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface as GoogleTwoFactorInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Cet email est déjà utilisé.')]
#[Vich\Uploadable]
class User implements UserInterface, PasswordAuthenticatedUserInterface, GoogleTwoFactorInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private ?string $email = null;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    /* =======================
       AVATAR
       ======================= */

    #[Vich\UploadableField(mapping: 'user_avatar', fileNameProperty: 'avatarName')]
    #[Ignore]
    private ?File $avatarFile = null;

    #[ORM\Column(nullable: true)]
    private ?string $avatarName = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $avatarUpdatedAt = null;

    /* =======================
       2FA
       ======================= */

    #[ORM\Column(nullable: true)]
    private ?string $googleAuthenticatorSecret = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isTwoFactorEnabled = false;

    #[ORM\Column(options: ['default' => false])]
    private bool $twoFactorRequired = false;

    /* =======================
       STATUT DE CONTRÔLE
       ======================= */

    #[ORM\Column(length: 50, options: ['default' => 'PENDING'])]
    private string $controlStatus = 'PENDING';

    /* =======================
       MÉTIER
       ======================= */

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(length: 255)]
    private ?string $matricule = null;

    #[ORM\ManyToOne(targetEntity: Fonction::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Fonction $fonction = null;

    /* =======================
       IDENTITÉ
       ======================= */

    public function __construct()
    {
        $this->controlStatus = 'PENDING';
    }

    public function getId(): ?int { return $this->id; }

    public function getEmail(): ?string { return $this->email; }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function setRoles(array|string $roles): self
    {
        $this->roles = is_array($roles) ? $roles : [$roles];
        return $this;
    }

    public function getPassword(): string { return $this->password; }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function eraseCredentials(): void {}

    /* =======================
       AVATAR – GETTERS / SETTERS MANQUANTS
       ======================= */

    public function getAvatarFile(): ?File
    {
        return $this->avatarFile;
    }

    public function setAvatarFile(?File $file): self
    {
        $this->avatarFile = $file;

        if ($file !== null) {
            $this->avatarUpdatedAt = new \DateTimeImmutable();
        }

        return $this;
    }

    public function avatarFile(): ?File
    {
        return $this->avatarFile;
    }

    public function getAvatarName(): ?string
    {
        return $this->avatarName;
    }

    public function setAvatarName(?string $name): self
    {
        $this->avatarName = $name;
        return $this;
    }

    public function getAvatarUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->avatarUpdatedAt;
    }

    /* =======================
       MÉTIER – GETTERS / SETTERS
       ======================= */

    public function getPrenom(): ?string { return $this->prenom; }
    public function setPrenom(string $prenom): self { $this->prenom = $prenom; return $this; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(string $nom): self { $this->nom = $nom; return $this; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $active): self { $this->isActive = $active; return $this; }

    public function getLastLoginAt(): ?\DateTimeImmutable { return $this->lastLoginAt; }
    public function setLastLoginAt(?\DateTimeImmutable $dt): self { $this->lastLoginAt = $dt; return $this; }

    public function getMatricule(): ?string { return $this->matricule; }
    public function setMatricule(?string $matricule): self { $this->matricule = $matricule; return $this; }

    public function getFonction(): ?Fonction { return $this->fonction; }
    public function setFonction(?Fonction $fonction): self { $this->fonction = $fonction; return $this; }

    /* =======================
       CONTROL STATUS
       ======================= */

    public function getControlStatus(): string { return $this->controlStatus; }
    public function setControlStatus(string $status): self { $this->controlStatus = $status; return $this; }

    /* =======================
       2FA INTERFACE
       ======================= */

    public function isGoogleAuthenticatorEnabled(): bool
    {
        return $this->isTwoFactorEnabled && !empty($this->googleAuthenticatorSecret);
    }

    public function getGoogleAuthenticatorUsername(): string { return (string) $this->email; }
    public function getGoogleAuthenticatorSecret(): ?string { return $this->googleAuthenticatorSecret; }
    public function setGoogleAuthenticatorSecret(?string $secret): self { $this->googleAuthenticatorSecret = $secret; return $this; }

    public function isTwoFactorEnabled(): bool { return $this->isTwoFactorEnabled; }
    public function setIsTwoFactorEnabled(bool $enabled): self { $this->isTwoFactorEnabled = $enabled; return $this; }

    public function isTwoFactorRequired(): bool { return $this->twoFactorRequired; }
    public function setTwoFactorRequired(bool $required): self { $this->twoFactorRequired = $required; return $this; }

    /* =======================
       SERIALISATION
       ======================= */

    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'roles' => $this->roles,
            'password' => $this->password,
            'isTwoFactorEnabled' => $this->isTwoFactorEnabled,
            'twoFactorRequired' => $this->twoFactorRequired,
            'googleAuthenticatorSecret' => $this->googleAuthenticatorSecret,
            'controlStatus' => $this->controlStatus,
            'isActive' => $this->isActive,
        ];
    }

    public function __unserialize(array $data): void
    {
        $this->id = $data['id'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->roles = $data['roles'] ?? [];
        $this->password = $data['password'] ?? '';
        $this->isTwoFactorEnabled = $data['isTwoFactorEnabled'] ?? false;
        $this->twoFactorRequired = $data['twoFactorRequired'] ?? false;
        $this->googleAuthenticatorSecret = $data['googleAuthenticatorSecret'] ?? null;
        $this->controlStatus = $data['controlStatus'] ?? 'PENDING';
        $this->isActive = $data['isActive'] ?? true;
    }
}
