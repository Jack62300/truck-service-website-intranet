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

    /* =====================================================
       AVATAR (VichUploader) — NON SÉRIALISABLE
       ===================================================== */

    #[Vich\UploadableField(
        mapping: 'user_avatar',
        fileNameProperty: 'avatarName'
    )]
    #[Ignore] // 🔒 empêche toute sérialisation en session
    private ?File $avatarFile = null;

    #[ORM\Column(nullable: true)]
    private ?string $avatarName = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $avatarUpdatedAt = null;

    /* =====================================================
       2FA GOOGLE
       ===================================================== */

    #[ORM\Column(nullable: true)]
    private ?string $googleAuthenticatorSecret = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $isTwoFactorEnabled = false;

    /**
     * Si true => à la prochaine connexion on impose l’activation 2FA.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $twoFactorRequired = false;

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

    /* =====================================================
       IDENTITÉ & SÉCURITÉ
       ===================================================== */

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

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
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    public function setRoles(array|string $roles): self
    {
        $this->roles = is_array($roles) ? $roles : [$roles];
        return $this;
    }
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function eraseCredentials(): void
    {
        // Rien à effacer
    }

    /* =====================================================
       AVATAR
       ===================================================== */

    public function setAvatarFile(?File $file = null): void
    {
        $this->avatarFile = $file;

        if ($file !== null) {
            $this->avatarUpdatedAt = new \DateTimeImmutable();
        }
    }

    public function getAvatarFile(): ?File
    {
        return $this->avatarFile;
    }

    public function setAvatarName(?string $name): void
    {
        $this->avatarName = $name;
    }

    public function getAvatarName(): ?string
    {
        return $this->avatarName;
    }

    public function getAvatarUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->avatarUpdatedAt;
    }

    /* =====================================================
       2FA – Scheb GoogleTwoFactorInterface
       ===================================================== */

    public function isGoogleAuthenticatorEnabled(): bool
    {
        return $this->isTwoFactorEnabled && !empty($this->googleAuthenticatorSecret);
    }

    public function getGoogleAuthenticatorUsername(): string
    {
        return (string) $this->email;
    }

    public function getGoogleAuthenticatorSecret(): ?string
    {
        return $this->googleAuthenticatorSecret;
    }

    public function setGoogleAuthenticatorSecret(?string $secret): self
    {
        $this->googleAuthenticatorSecret = $secret;
        return $this;
    }

    public function isTwoFactorEnabled(): bool
    {
        return $this->isTwoFactorEnabled;
    }

    public function setIsTwoFactorEnabled(bool $enabled): self
    {
        $this->isTwoFactorEnabled = $enabled;
        return $this;
    }

    public function isTwoFactorRequired(): bool
    {
        return $this->twoFactorRequired;
    }

    public function setTwoFactorRequired(bool $required): self
    {
        $this->twoFactorRequired = $required;
        return $this;
    }

    public function getLastLoginAt(): ?\DateTimeImmutable
    {
        return $this->lastLoginAt;
    }

    public function setLastLoginAt(?\DateTimeImmutable $dt): self
    {
        $this->lastLoginAt = $dt;
        return $this;
    }

    /* =====================================================
       RÈGLE MÉTIER : DÉSACTIVATION 2FA
       ===================================================== */

    public function disableTwoFactor(): void
    {
        if ($this->twoFactorRequired) {
            throw new \LogicException(
                'Impossible de désactiver la 2FA lorsqu’elle est obligatoire.'
            );
        }

        $this->isTwoFactorEnabled = false;
        $this->googleAuthenticatorSecret = null;
    }

    /* =====================================================
       SÉRIALISATION SÉCURISÉE (SESSION)
       ===================================================== */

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
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getMatricule(): ?string
    {
        return $this->matricule;
    }

    public function setMatricule(string $matricule): static
    {
        $this->matricule = $matricule;

        return $this;
    }

    public function getFonction(): ?Fonction
    {
        return $this->fonction;
    }

    public function setFonction(?Fonction $fonction): self
    {
        $this->fonction = $fonction;
        return $this;
    }
    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }
}
