<?php

namespace App\Entity;

use App\Repository\UserRepository;
use App\Entity\Fonction;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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
#[ORM\Table(name: 'user', indexes: [
    new ORM\Index(columns: ['is_active'], name: 'idx_user_is_active'),
    new ORM\Index(columns: ['email'], name: 'idx_user_email'),
])]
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

    /**
     * Permissions granulaires explicites de l'utilisateur.
     * Complète les permissions dérivées des rôles.
     */
    #[ORM\Column(type: 'json')]
    private array $permissions = [];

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
       MÉTIER
       ======================= */

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastLoginAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastActivityAt = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le prénom ne peut pas dépasser {{ limit }} caractères')]
    private ?string $prenom = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire')]
    #[Assert\Length(max: 255, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères')]
    private ?string $nom = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $isActive = true;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le matricule est obligatoire')]
    #[Assert\Length(max: 50, maxMessage: 'Le matricule ne peut pas dépasser {{ limit }} caractères')]
    private ?string $matricule = null;

    #[ORM\ManyToOne(targetEntity: Fonction::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Fonction $fonction = null;

    /**
     * Token sécurisé pour l'export iCalendar
     */
    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $icsToken = null;

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $contractHours = null;

    /**
     * Secteurs autorisés pour la connexion: exploitation, securite, administration
     */
    #[ORM\Column(type: 'json')]
    private array $allowedSectors = ['exploitation'];

    public const SECTOR_EXPLOITATION = 'exploitation';
    public const SECTOR_SECURITE = 'securite';
    public const SECTOR_ADMINISTRATION = 'administration';

    public const SECTORS = [
        self::SECTOR_EXPLOITATION => 'Exploitation',
        self::SECTOR_SECURITE => 'Sécurité',
        self::SECTOR_ADMINISTRATION => 'Administration',
    ];

    /* =======================
       PLANNING
       ======================= */

    /**
     * @var Collection<int, PlanningShift>
     */
    #[ORM\ManyToMany(targetEntity: PlanningShift::class, mappedBy: 'agents')]
    private Collection $planningShifts;

    /**
     * @var Collection<int, TimeOff>
     */
    #[ORM\OneToMany(targetEntity: TimeOff::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    private Collection $timeOffs;

    /* =======================
       IDENTITÉ
       ======================= */

    public function __construct()
    {
        $this->planningShifts = new ArrayCollection();
        $this->timeOffs = new ArrayCollection();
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

    /* =======================
       PERMISSIONS
       ======================= */

    /**
     * Retourne les permissions explicites de l'utilisateur.
     */
    public function getPermissions(): array
    {
        return $this->permissions;
    }

    /**
     * Définit les permissions explicites de l'utilisateur.
     */
    public function setPermissions(array $permissions): self
    {
        $this->permissions = array_values(array_unique($permissions));
        return $this;
    }

    /**
     * Vérifie si l'utilisateur possède une permission explicite.
     */
    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * Ajoute une permission à l'utilisateur.
     */
    public function addPermission(string $permission): self
    {
        if (!in_array($permission, $this->permissions, true)) {
            $this->permissions[] = $permission;
        }
        return $this;
    }

    /**
     * Supprime une permission de l'utilisateur.
     */
    public function removePermission(string $permission): self
    {
        $this->permissions = array_values(array_filter(
            $this->permissions,
            fn($p) => $p !== $permission
        ));
        return $this;
    }

    /**
     * Vérifie si l'utilisateur possède toutes les permissions spécifiées.
     */
    public function hasAllPermissions(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($permission)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Vérifie si l'utilisateur possède au moins une des permissions spécifiées.
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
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

    public function getLastActivityAt(): ?\DateTimeImmutable { return $this->lastActivityAt; }
    public function setLastActivityAt(?\DateTimeImmutable $dt): self { $this->lastActivityAt = $dt; return $this; }

    public function getMatricule(): ?string { return $this->matricule; }
    public function setMatricule(?string $matricule): self { $this->matricule = $matricule; return $this; }

    public function getFonction(): ?Fonction { return $this->fonction; }
    public function setFonction(?Fonction $fonction): self { $this->fonction = $fonction; return $this; }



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

    /**
     * Désactive la double authentification.
     *
     * @throws \LogicException Si le 2FA est obligatoire (twoFactorRequired = true)
     */
    public function disableTwoFactor(): void
    {
        // 🔒 Règle métier : empêcher la désactivation si le 2FA est obligatoire
        if ($this->twoFactorRequired) {
            throw new \LogicException(
                'La double authentification est obligatoire et ne peut pas être désactivée.'
            );
        }

        // Désactivation complète du 2FA
        $this->isTwoFactorEnabled = false;
        $this->googleAuthenticatorSecret = null;
    }

    /**
     * Réinitialise complètement le 2FA (admin uniquement).
     * Permet de forcer un utilisateur à reconfigurer son 2FA.
     *
     * @return void
     */
    public function resetTwoFactor(): void
    {
        // Réinitialiser comme si le compte était nouveau
        $this->googleAuthenticatorSecret = null;
        $this->isTwoFactorEnabled = false;
        $this->twoFactorRequired = true; // Obligera à réactiver au prochain login
    }

    /* =======================
       PLANNING - GETTERS / SETTERS
       ======================= */

    /**
     * @return Collection<int, PlanningShift>
     */
    public function getPlanningShifts(): Collection
    {
        return $this->planningShifts;
    }

    public function addPlanningShift(PlanningShift $shift): self
    {
        if (!$this->planningShifts->contains($shift)) {
            $this->planningShifts->add($shift);
            $shift->addAgent($this);
        }
        return $this;
    }

    public function removePlanningShift(PlanningShift $shift): self
    {
        if ($this->planningShifts->removeElement($shift)) {
            $shift->removeAgent($this);
        }
        return $this;
    }

    /**
     * @return Collection<int, TimeOff>
     */
    public function getTimeOffs(): Collection
    {
        return $this->timeOffs;
    }

    public function addTimeOff(TimeOff $timeOff): self
    {
        if (!$this->timeOffs->contains($timeOff)) {
            $this->timeOffs->add($timeOff);
            $timeOff->setUser($this);
        }
        return $this;
    }

    public function removeTimeOff(TimeOff $timeOff): self
    {
        if ($this->timeOffs->removeElement($timeOff)) {
            if ($timeOff->getUser() === $this) {
                $timeOff->setUser(null);
            }
        }
        return $this;
    }

    /**
     * Retourne les congés approuvés pour une période donnée
     */
    public function getApprovedTimeOffsForPeriod(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->timeOffs->filter(function(TimeOff $timeOff) use ($start, $end) {
            return $timeOff->isApproved()
                && $timeOff->getStartDate() <= $end
                && $timeOff->getEndDate() >= $start;
        })->toArray();
    }

    /**
     * Retourne les postes planifiés pour une période donnée
     */
    public function getPlanningShiftsForPeriod(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->planningShifts->filter(function(PlanningShift $shift) use ($start, $end) {
            return $shift->getStartAt() <= $end && $shift->getEndAt() >= $start;
        })->toArray();
    }

    /**
     * Calcule le total d'heures travaillées pour un mois donné
     */
    public function getTotalHoursForMonth(int $year, int $month): float
    {
        $start = new \DateTimeImmutable("$year-$month-01 00:00:00");
        $end = $start->modify('last day of this month 23:59:59');

        $totalHours = 0;
        foreach ($this->planningShifts as $shift) {
            if ($shift->getStartAt() >= $start && $shift->getEndAt() <= $end) {
                $totalHours += $shift->getDurationInHours();
            }
        }

        return $totalHours;
    }

    /**
     * Vérifie si l'agent a des congés approuvés pour une date donnée
     */
    public function isOnLeaveAt(\DateTimeInterface $date): bool
    {
        foreach ($this->timeOffs as $timeOff) {
            if ($timeOff->isApproved()
                && $timeOff->getStartDate() <= $date
                && $timeOff->getEndDate() >= $date) {
                return true;
            }
        }
        return false;
    }

    /* =======================
       SERIALISATION
       ======================= */

    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'roles' => $this->roles,
            'permissions' => $this->permissions,
            'password' => $this->password,
            'isTwoFactorEnabled' => $this->isTwoFactorEnabled,
            'twoFactorRequired' => $this->twoFactorRequired,
            'googleAuthenticatorSecret' => $this->googleAuthenticatorSecret,
            'isActive' => $this->isActive,
        ];
    }

    public function __unserialize(array $data): void
    {
        $this->id = $data['id'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->roles = $data['roles'] ?? [];
        $this->permissions = $data['permissions'] ?? [];
        $this->password = $data['password'] ?? '';
        $this->isTwoFactorEnabled = $data['isTwoFactorEnabled'] ?? false;
        $this->twoFactorRequired = $data['twoFactorRequired'] ?? false;
        $this->googleAuthenticatorSecret = $data['googleAuthenticatorSecret'] ?? null;
        $this->isActive = $data['isActive'] ?? true;
    }

    /**
     * Génère une couleur unique pour cet utilisateur (basée sur son ID)
     * Palette de couleurs harmonieuses TWV
     */
    public function getCalendarColor(): string
    {
        if (!$this->id) {
            return '#3498db'; // Couleur par défaut
        }

        // Palette de 20 couleurs harmonieuses (évitant le jaune TWV pour meilleure lisibilité)
        $colors = [
            '#3498db', // Bleu
            '#e74c3c', // Rouge
            '#2ecc71', // Vert
            '#9b59b6', // Violet
            '#1abc9c', // Turquoise
            '#e67e22', // Orange
            '#34495e', // Gris foncé
            '#16a085', // Sarcelle
            '#27ae60', // Vert foncé
            '#2980b9', // Bleu foncé
            '#8e44ad', // Violet foncé
            '#c0392b', // Rouge foncé
            '#d35400', // Orange foncé
            '#7f8c8d', // Gris
            '#2c3e50', // Bleu nuit
            '#e91e63', // Rose
            '#00bcd4', // Cyan
            '#4caf50', // Vert clair
            '#ff5722', // Orange vif
            '#795548', // Marron
        ];

        return $colors[$this->id % count($colors)];
    }

    /* =======================
       ICS TOKEN
       ======================= */

    public function getIcsToken(): ?string
    {
        return $this->icsToken;
    }

    public function setIcsToken(?string $icsToken): self
    {
        $this->icsToken = $icsToken;
        return $this;
    }

    /**
     * Génère un nouveau token ICS sécurisé
     */
    public function generateIcsToken(): self
    {
        $this->icsToken = bin2hex(random_bytes(32));
        return $this;
    }

    public function getContractHours(): ?float
    {
        return $this->contractHours;
    }

    public function setContractHours(?float $contractHours): self
    {
        $this->contractHours = $contractHours;
        return $this;
    }

    /* =======================
       SECTEURS
       ======================= */

    public function getAllowedSectors(): array
    {
        return $this->allowedSectors;
    }

    public function setAllowedSectors(array $sectors): self
    {
        $this->allowedSectors = $sectors;
        return $this;
    }

    public function addAllowedSector(string $sector): self
    {
        if (!in_array($sector, $this->allowedSectors)) {
            $this->allowedSectors[] = $sector;
        }
        return $this;
    }

    public function removeAllowedSector(string $sector): self
    {
        $this->allowedSectors = array_values(array_filter(
            $this->allowedSectors,
            fn($s) => $s !== $sector
        ));
        return $this;
    }

    public function canAccessSector(string $sector): bool
    {
        // Les admins ont accès à tout via le secteur administration
        if (in_array(self::SECTOR_ADMINISTRATION, $this->allowedSectors)) {
            return true;
        }

        // Vérifier que le secteur est dans les secteurs autorisés
        if (!in_array($sector, $this->allowedSectors)) {
            return false;
        }

        // Vérification des rôles requis par secteur
        return match ($sector) {
            self::SECTOR_SECURITE => $this->hasRole('ROLE_RONDIER') || $this->hasRole('ROLE_ADMIN'),
            self::SECTOR_ADMINISTRATION => $this->hasRole('ROLE_ADMIN') || $this->hasRole('ROLE_SUPPORT'),
            self::SECTOR_EXPLOITATION => true, // Tout utilisateur actif peut accéder à l'exploitation
            default => false,
        };
    }

    /**
     * Vérifie si l'utilisateur possède un rôle spécifique
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->getRoles());
    }

    public function isAdmin(): bool
    {
        return in_array(self::SECTOR_ADMINISTRATION, $this->allowedSectors)
            || in_array('ROLE_ADMIN', $this->roles);
    }
}
