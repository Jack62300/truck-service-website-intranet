<?php

namespace App\Security;

/**
 * Mappe les rôles existants vers les permissions correspondantes.
 * Assure la rétrocompatibilité pendant la transition vers le système de permissions.
 */
final class RolePermissionMapper
{
    /**
     * Mapping des rôles vers leurs permissions par défaut.
     * Un utilisateur avec un rôle obtient automatiquement toutes les permissions listées.
     */
    private const ROLE_PERMISSIONS = [
        // ROLE_USER: permissions de base pour tout utilisateur connecté
        'ROLE_USER' => [
            // Clés
            Permission::KEY_VIEW,
            Permission::KEY_LOAN,
            Permission::KEY_RETURN,
            // SOS
            Permission::SOS_TRIGGER,
            // Main courante
            Permission::MAINLOG_VIEW,
            Permission::MAINLOG_CREATE,
            Permission::MAINLOG_CLOSE,
            // Incidents
            Permission::INCIDENT_VIEW,
            Permission::INCIDENT_CREATE,
            // Tâches
            Permission::TASK_VIEW,
            Permission::TASK_START,
            Permission::TASK_STOP,
            // Consommables
            Permission::CONSUMABLE_VIEW,
            Permission::CONSUMABLE_USAGE,
            // Planning
            Permission::PLANNING_VIEW,
            // Congés
            Permission::TIMEOFF_VIEW,
            Permission::TIMEOFF_CREATE,
            // Boutique
            Permission::BOUTIQUE_VIEW,
            Permission::BOUTIQUE_ORDER,
            // Interdictions chauffeurs
            Permission::DRIVER_BAN_VIEW,
            Permission::DRIVER_BAN_CREATE,
            // Contrôles
            Permission::CONTROLE_VIEW,
            Permission::CONTROLE_CREATE,
            // Entrées
            Permission::ENTRY_LOG_VIEW,
            Permission::ENTRY_LOG_CREATE,
            // Consignes
            Permission::CONSIGNE_VIEW,
            Permission::CONSIGNE_CREATE,
            // Nicollin
            Permission::NICOLIN_VIEW,
            Permission::NICOLIN_CREATE,
            // Blocage camion
            Permission::TRUCK_BLOCKAGE_VIEW,
            Permission::TRUCK_BLOCKAGE_CREATE,
            // Vélos
            Permission::BIKE_CONTROL_VIEW,
            Permission::BIKE_CONTROL_CREATE,
            // Parking
            Permission::PARKING_VIEW,
            Permission::PARKING_CREATE,
            // Contrôle incendie
            Permission::FIRE_CONTROL_VIEW,
            Permission::FIRE_CONTROL_CREATE,
            // Alertes QR d'urgence (tous peuvent voir)
            Permission::EMERGENCY_QR_ALERTS_VIEW,
        ],

        // ROLE_RONDIER: permissions spécifiques aux rondes
        'ROLE_RONDIER' => [
            Permission::PATROL_VIEW,
            Permission::PATROL_START,
            Permission::PATROL_CHECKPOINT,
            // Sites (accès lecture pour les rondes)
            Permission::SITE_VIEW,
        ],

        // ROLE_BUREAU: permissions administratives basiques
        'ROLE_BUREAU' => [
            Permission::PLANNING_VIEW_ALL,
            Permission::PLANNING_EXPORT,
            // Bons d'intervention
            Permission::BON_INTERVENTION_VIEW,
            Permission::BON_INTERVENTION_CREATE,
            // Clients
            Permission::CLIENT_VIEW,
        ],

        // ROLE_COMPTA: permissions comptabilité
        'ROLE_COMPTA' => [
            Permission::CASH_VIEW,
            Permission::PLANNING_VIEW_ALL,
            Permission::PLANNING_EXPORT,
        ],

        // ROLE_SUPPORT: accès au dashboard admin et fonctions support
        'ROLE_SUPPORT' => [
            Permission::ADMIN_DASHBOARD,
            Permission::SOS_VIEW_ALERTS,
            Permission::SOS_ACKNOWLEDGE,
            Permission::SOS_HISTORY,
            Permission::MAINLOG_ADMIN_VIEW,
            Permission::INCIDENT_ADMIN_VIEW,
            Permission::TASK_ADMIN_VIEW,
            Permission::PATROL_ADMIN_VIEW,
            Permission::KEY_ADMIN_VIEW,
            Permission::CASH_VIEW,
            Permission::CASH_OPERATE,
            Permission::ACTION_LOG_VIEW,
            Permission::ENTRY_LOG_ADMIN,
            Permission::CONSIGNE_VALIDATE,
            // Alertes QR d'urgence
            Permission::EMERGENCY_QR_ALERTS_ACKNOWLEDGE,
        ],

        // ROLE_CHEF_EQUIPE: chef d'équipe - peut approuver congés et gérer planning
        'ROLE_CHEF_EQUIPE' => [
            Permission::TIMEOFF_APPROVE,
            Permission::TIMEOFF_REJECT,
            Permission::PLANNING_CREATE,
            Permission::PLANNING_EDIT,
            Permission::PLANNING_DELETE,
            Permission::ADMIN_USERS_VIEW,
        ],

        // ROLE_ADMIN: accès complet à l'administration
        'ROLE_ADMIN' => [
            // Users
            Permission::ADMIN_USERS_VIEW,
            Permission::ADMIN_USERS_CREATE,
            Permission::ADMIN_USERS_EDIT,
            Permission::ADMIN_USERS_DELETE,
            Permission::ADMIN_USERS_TOGGLE,
            Permission::ADMIN_USERS_RESET_2FA,
            // Clés admin
            Permission::KEY_ADMIN_VIEW,
            Permission::KEY_ADMIN_CREATE,
            Permission::KEY_ADMIN_EDIT,
            Permission::KEY_ADMIN_DELETE,
            // Tâches admin
            Permission::TASK_ADMIN_VIEW,
            Permission::TASK_ADMIN_CREATE,
            Permission::TASK_ADMIN_EDIT,
            Permission::TASK_ADMIN_DELETE,
            // Consommables admin
            Permission::CONSUMABLE_CREATE,
            Permission::CONSUMABLE_EDIT,
            Permission::CONSUMABLE_DELETE,
            // Planning complet
            Permission::PLANNING_VIEW_ALL,
            Permission::PLANNING_CREATE,
            Permission::PLANNING_EDIT,
            Permission::PLANNING_DELETE,
            Permission::PLANNING_EXPORT,
            // Congés
            Permission::TIMEOFF_APPROVE,
            Permission::TIMEOFF_REJECT,
            // Rondes admin
            Permission::PATROL_ADMIN_VIEW,
            Permission::PATROL_ADMIN_CREATE,
            Permission::PATROL_ADMIN_EDIT,
            // Boutique admin
            Permission::BOUTIQUE_ADMIN,
            // Caisse admin
            Permission::CASH_ADMIN,
            Permission::CASH_CLOSE,
            // Driver ban admin
            Permission::DRIVER_BAN_ADMIN,
            // Contrôles admin
            Permission::CONTROLE_ADMIN,
            // Sites
            Permission::SITE_VIEW,
            Permission::SITE_CREATE,
            Permission::SITE_EDIT,
            Permission::SITE_DELETE,
            // Admin général
            Permission::ADMIN_DASHBOARD,
            Permission::ADMIN_SETTINGS,
            Permission::ACTION_LOG_VIEW,
            // Bons d'intervention admin
            Permission::BON_INTERVENTION_VIEW,
            Permission::BON_INTERVENTION_CREATE,
            Permission::BON_INTERVENTION_ADMIN,
            // Clients admin
            Permission::CLIENT_VIEW,
            Permission::CLIENT_CREATE,
            Permission::CLIENT_EDIT,
            Permission::CLIENT_DELETE,
            // Contrôle incendie admin
            Permission::FIRE_CONTROL_VIEW,
            Permission::FIRE_CONTROL_CREATE,
            Permission::FIRE_EQUIPMENT_CREATE,
            Permission::FIRE_EQUIPMENT_EDIT,
            Permission::FIRE_EQUIPMENT_DELETE,
            Permission::FIRE_TYPE_ADMIN,
            // QR codes d'urgence
            Permission::EMERGENCY_QR_VIEW,
            Permission::EMERGENCY_QR_CREATE,
            Permission::EMERGENCY_QR_ADMIN,
            Permission::EMERGENCY_QR_ALERTS_VIEW,
            Permission::EMERGENCY_QR_ALERTS_ACKNOWLEDGE,
            // Accès rapide
            Permission::QUICK_ACCESS_MANAGE,
        ],

        // ROLE_DEV: toutes les permissions (hérité de ROLE_ADMIN)
        'ROLE_DEV' => [
            // Le ROLE_DEV hérite de ROLE_ADMIN via la hiérarchie,
            // donc il obtient automatiquement toutes les permissions
        ],
    ];

    /**
     * Hiérarchie des rôles (doit correspondre à security.yaml).
     */
    private const ROLE_HIERARCHY = [
        'ROLE_BUREAU' => ['ROLE_USER'],
        'ROLE_COMPTA' => ['ROLE_USER'],
        'ROLE_RONDIER' => ['ROLE_USER'],
        'ROLE_SUPPORT' => ['ROLE_USER', 'ROLE_BUREAU'],
        'ROLE_CHEF_EQUIPE' => ['ROLE_SUPPORT', 'ROLE_BUREAU', 'ROLE_RONDIER'],
        'ROLE_ADMIN' => ['ROLE_CHEF_EQUIPE', 'ROLE_SUPPORT', 'ROLE_BUREAU', 'ROLE_COMPTA', 'ROLE_RONDIER'],
        'ROLE_DEV' => ['ROLE_ADMIN'],
    ];

    /**
     * Retourne toutes les permissions pour un rôle donné, incluant les rôles hérités.
     */
    public static function getPermissionsForRole(string $role): array
    {
        $permissions = self::ROLE_PERMISSIONS[$role] ?? [];

        // Ajouter les permissions des rôles hérités
        $inheritedRoles = self::ROLE_HIERARCHY[$role] ?? [];
        foreach ($inheritedRoles as $inheritedRole) {
            $permissions = array_merge($permissions, self::getPermissionsForRole($inheritedRole));
        }

        return array_unique($permissions);
    }

    /**
     * Retourne toutes les permissions pour un ensemble de rôles.
     */
    public static function getPermissionsForRoles(array $roles): array
    {
        $permissions = [];
        foreach ($roles as $role) {
            $permissions = array_merge($permissions, self::getPermissionsForRole($role));
        }
        return array_unique($permissions);
    }

    /**
     * Vérifie si un rôle donne accès à une permission.
     */
    public static function roleHasPermission(string $role, string $permission): bool
    {
        return in_array($permission, self::getPermissionsForRole($role), true);
    }

    /**
     * Retourne le mapping complet des rôles vers les permissions.
     */
    public static function getRolePermissionsMapping(): array
    {
        return self::ROLE_PERMISSIONS;
    }

    /**
     * Retourne les permissions directes d'un rôle (sans héritage).
     */
    public static function getDirectPermissionsForRole(string $role): array
    {
        return self::ROLE_PERMISSIONS[$role] ?? [];
    }
}
