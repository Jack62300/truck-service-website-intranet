<?php

namespace App\Twig;

use App\Entity\User;
use App\Security\Permission;
use App\Security\RolePermissionMapper;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppTwigExtension extends AbstractExtension
{
    private const JOURS_FR = [
        'Monday' => 'Lundi',
        'Tuesday' => 'Mardi',
        'Wednesday' => 'Mercredi',
        'Thursday' => 'Jeudi',
        'Friday' => 'Vendredi',
        'Saturday' => 'Samedi',
        'Sunday' => 'Dimanche',
    ];

    private const MOIS_FR = [
        'January' => 'Janvier',
        'February' => 'Février',
        'March' => 'Mars',
        'April' => 'Avril',
        'May' => 'Mai',
        'June' => 'Juin',
        'July' => 'Juillet',
        'August' => 'Août',
        'September' => 'Septembre',
        'October' => 'Octobre',
        'November' => 'Novembre',
        'December' => 'Décembre',
    ];

    public function getFilters(): array
    {
        return [
            new TwigFilter('str_pad', [$this, 'strPad']),
            new TwigFilter('date_fr', [$this, 'dateFr']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('user_grade', [$this, 'getUserGrade']),
            new TwigFunction('get_role_permissions', [$this, 'getRolePermissions']),
            new TwigFunction('get_all_permissions_grouped', [$this, 'getAllPermissionsGrouped']),
            new TwigFunction('has_any_admin_permission', [$this, 'hasAnyAdminPermission']),
        ];
    }

    /**
     * Retourne les permissions accordées par les rôles d'un utilisateur
     */
    public function getRolePermissions(User $user): array
    {
        return RolePermissionMapper::getPermissionsForRoles($user->getRoles());
    }

    /**
     * Retourne toutes les permissions groupées
     */
    public function getAllPermissionsGrouped(): array
    {
        return Permission::getGrouped();
    }

    /**
     * Vérifie si l'utilisateur a au moins une permission d'administration.
     * Utilisé pour afficher/masquer le bouton Admin dans la navbar.
     */
    public function hasAnyAdminPermission(User $user): bool
    {
        // Liste des permissions qui donnent accès au panneau d'administration
        $adminPermissions = [
            // Admin général
            Permission::ADMIN_DASHBOARD,
            Permission::ADMIN_SETTINGS,
            Permission::ACTION_LOG_VIEW,
            // Admin utilisateurs
            Permission::ADMIN_USERS_VIEW,
            Permission::ADMIN_USERS_CREATE,
            Permission::ADMIN_USERS_EDIT,
            // Admin clés
            Permission::KEY_ADMIN_VIEW,
            Permission::KEY_ADMIN_CREATE,
            Permission::KEY_ADMIN_EDIT,
            // Admin tâches
            Permission::TASK_ADMIN_VIEW,
            Permission::TASK_ADMIN_CREATE,
            Permission::TASK_ADMIN_EDIT,
            // Admin rondes
            Permission::PATROL_ADMIN_VIEW,
            Permission::PATROL_ADMIN_CREATE,
            Permission::PATROL_ADMIN_EDIT,
            // Admin caisse
            Permission::CASH_ADMIN,
            Permission::CASH_VIEW,
            // Admin boutique
            Permission::BOUTIQUE_ADMIN,
            // Admin autres
            Permission::MAINLOG_ADMIN_VIEW,
            Permission::INCIDENT_ADMIN_VIEW,
            Permission::DRIVER_BAN_ADMIN,
            Permission::CONTROLE_ADMIN,
            Permission::ENTRY_LOG_ADMIN,
            Permission::BON_INTERVENTION_ADMIN,
            // Sites
            Permission::SITE_CREATE,
            Permission::SITE_EDIT,
            // Clients
            Permission::CLIENT_CREATE,
            Permission::CLIENT_EDIT,
            // Consommables admin
            Permission::CONSUMABLE_CREATE,
            Permission::CONSUMABLE_EDIT,
            // Planning admin
            Permission::PLANNING_CREATE,
            Permission::PLANNING_EDIT,
            // Congés admin
            Permission::TIMEOFF_APPROVE,
        ];

        // Vérifier les permissions explicites de l'utilisateur
        foreach ($adminPermissions as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        // Vérifier les permissions dérivées des rôles
        $rolePermissions = RolePermissionMapper::getPermissionsForRoles($user->getRoles());
        foreach ($adminPermissions as $permission) {
            if (in_array($permission, $rolePermissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string|int $value
     */
    public function strPad($value, int $length = 2, string $padString = '0', string $direction = 'left'): string
    {
        $type = match ($direction) {
            'right' => STR_PAD_RIGHT,
            'both'  => STR_PAD_BOTH,
            default => STR_PAD_LEFT,
        };

        return str_pad((string) $value, $length, $padString, $type);
    }

    /**
     * Formate une date en français
     * @param \DateTimeInterface|string $date
     */
    public function dateFr($date, string $format = 'l d F Y'): string
    {
        if (is_string($date)) {
            $date = new \DateTime($date, new \DateTimeZone('Europe/Paris'));
        }

        // Définir le fuseau horaire Europe/Paris
        if ($date instanceof \DateTime) {
            $date = $date->setTimezone(new \DateTimeZone('Europe/Paris'));
        }

        $formatted = $date->format($format);

        // Remplacer les jours en anglais par français
        $formatted = strtr($formatted, self::JOURS_FR);

        // Remplacer les mois en anglais par français
        $formatted = strtr($formatted, self::MOIS_FR);

        return $formatted;
    }

    /**
     * Retourne le grade le plus élevé de l'utilisateur
     */
    public function getUserGrade(array $roles): string
    {
        // Ordre hiérarchique (du plus élevé au plus bas)
        if (in_array('ROLE_DEV', $roles, true)) {
            return 'Développeur';
        }
        if (in_array('ROLE_ADMIN', $roles, true)) {
            return 'Administrateur';
        }
        if (in_array('ROLE_CHEF_EQUIPE', $roles, true)) {
            return 'Chef d\'équipe';
        }
        if (in_array('ROLE_SUPPORT', $roles, true)) {
            return 'Support';
        }
        if (in_array('ROLE_RONDIER', $roles, true)) {
            return 'Rondier';
        }
        if (in_array('ROLE_BUREAU', $roles, true)) {
            return 'Bureau';
        }
        return 'Utilisateur';
    }
}
