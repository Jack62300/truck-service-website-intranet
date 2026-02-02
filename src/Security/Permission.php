<?php

namespace App\Security;

/**
 * Constantes de permissions granulaires pour le système d'autorisation.
 *
 * Remplace progressivement les rôles (ROLE_USER, ROLE_ADMIN, etc.) par
 * des permissions atomiques qui peuvent être assignées individuellement.
 */
final class Permission
{
    // ============================================
    // CLÉS
    // ============================================
    public const KEY_VIEW = 'KEY_VIEW';
    public const KEY_LOAN = 'KEY_LOAN';
    public const KEY_RETURN = 'KEY_RETURN';
    public const KEY_ADMIN_VIEW = 'KEY_ADMIN_VIEW';
    public const KEY_ADMIN_CREATE = 'KEY_ADMIN_CREATE';
    public const KEY_ADMIN_EDIT = 'KEY_ADMIN_EDIT';
    public const KEY_ADMIN_DELETE = 'KEY_ADMIN_DELETE';

    // ============================================
    // SOS / PANIC
    // ============================================
    public const SOS_TRIGGER = 'SOS_TRIGGER';
    public const SOS_VIEW_ALERTS = 'SOS_VIEW_ALERTS';
    public const SOS_ACKNOWLEDGE = 'SOS_ACKNOWLEDGE';
    public const SOS_HISTORY = 'SOS_HISTORY';

    // ============================================
    // MAIN COURANTE
    // ============================================
    public const MAINLOG_VIEW = 'MAINLOG_VIEW';
    public const MAINLOG_CREATE = 'MAINLOG_CREATE';
    public const MAINLOG_CLOSE = 'MAINLOG_CLOSE';
    public const MAINLOG_ADMIN_VIEW = 'MAINLOG_ADMIN_VIEW';

    // ============================================
    // RAPPORTS D'INCIDENT
    // ============================================
    public const INCIDENT_VIEW = 'INCIDENT_VIEW';
    public const INCIDENT_CREATE = 'INCIDENT_CREATE';
    public const INCIDENT_ADMIN_VIEW = 'INCIDENT_ADMIN_VIEW';

    // ============================================
    // TÂCHES
    // ============================================
    public const TASK_VIEW = 'TASK_VIEW';
    public const TASK_START = 'TASK_START';
    public const TASK_STOP = 'TASK_STOP';
    public const TASK_ADMIN_VIEW = 'TASK_ADMIN_VIEW';
    public const TASK_ADMIN_CREATE = 'TASK_ADMIN_CREATE';
    public const TASK_ADMIN_EDIT = 'TASK_ADMIN_EDIT';
    public const TASK_ADMIN_DELETE = 'TASK_ADMIN_DELETE';

    // ============================================
    // CONSOMMABLES
    // ============================================
    public const CONSUMABLE_VIEW = 'CONSUMABLE_VIEW';
    public const CONSUMABLE_USAGE = 'CONSUMABLE_USAGE';
    public const CONSUMABLE_CREATE = 'CONSUMABLE_CREATE';
    public const CONSUMABLE_EDIT = 'CONSUMABLE_EDIT';
    public const CONSUMABLE_DELETE = 'CONSUMABLE_DELETE';

    // ============================================
    // PLANNING
    // ============================================
    public const PLANNING_VIEW = 'PLANNING_VIEW';
    public const PLANNING_VIEW_ALL = 'PLANNING_VIEW_ALL';
    public const PLANNING_CREATE = 'PLANNING_CREATE';
    public const PLANNING_EDIT = 'PLANNING_EDIT';
    public const PLANNING_DELETE = 'PLANNING_DELETE';
    public const PLANNING_EXPORT = 'PLANNING_EXPORT';

    // ============================================
    // CONGÉS
    // ============================================
    public const TIMEOFF_VIEW = 'TIMEOFF_VIEW';
    public const TIMEOFF_CREATE = 'TIMEOFF_CREATE';
    public const TIMEOFF_APPROVE = 'TIMEOFF_APPROVE';
    public const TIMEOFF_REJECT = 'TIMEOFF_REJECT';

    // ============================================
    // ADMIN USERS
    // ============================================
    public const ADMIN_USERS_VIEW = 'ADMIN_USERS_VIEW';
    public const ADMIN_USERS_CREATE = 'ADMIN_USERS_CREATE';
    public const ADMIN_USERS_EDIT = 'ADMIN_USERS_EDIT';
    public const ADMIN_USERS_DELETE = 'ADMIN_USERS_DELETE';
    public const ADMIN_USERS_TOGGLE = 'ADMIN_USERS_TOGGLE';
    public const ADMIN_USERS_RESET_2FA = 'ADMIN_USERS_RESET_2FA';

    // ============================================
    // RONDES
    // ============================================
    public const PATROL_VIEW = 'PATROL_VIEW';
    public const PATROL_START = 'PATROL_START';
    public const PATROL_CHECKPOINT = 'PATROL_CHECKPOINT';
    public const PATROL_ADMIN_VIEW = 'PATROL_ADMIN_VIEW';
    public const PATROL_ADMIN_CREATE = 'PATROL_ADMIN_CREATE';
    public const PATROL_ADMIN_EDIT = 'PATROL_ADMIN_EDIT';

    // ============================================
    // BOUTIQUE
    // ============================================
    public const BOUTIQUE_VIEW = 'BOUTIQUE_VIEW';
    public const BOUTIQUE_ORDER = 'BOUTIQUE_ORDER';
    public const BOUTIQUE_ADMIN = 'BOUTIQUE_ADMIN';

    // ============================================
    // CAISSE
    // ============================================
    public const CASH_VIEW = 'CASH_VIEW';
    public const CASH_OPERATE = 'CASH_OPERATE';
    public const CASH_ADMIN = 'CASH_ADMIN';
    public const CASH_CLOSE = 'CASH_CLOSE';

    // ============================================
    // INTERDICTIONS CHAUFFEURS
    // ============================================
    public const DRIVER_BAN_VIEW = 'DRIVER_BAN_VIEW';
    public const DRIVER_BAN_CREATE = 'DRIVER_BAN_CREATE';
    public const DRIVER_BAN_ADMIN = 'DRIVER_BAN_ADMIN';

    // ============================================
    // CONTRÔLES
    // ============================================
    public const CONTROLE_VIEW = 'CONTROLE_VIEW';
    public const CONTROLE_CREATE = 'CONTROLE_CREATE';
    public const CONTROLE_ADMIN = 'CONTROLE_ADMIN';

    // ============================================
    // SITES
    // ============================================
    public const SITE_VIEW = 'SITE_VIEW';
    public const SITE_CREATE = 'SITE_CREATE';
    public const SITE_EDIT = 'SITE_EDIT';
    public const SITE_DELETE = 'SITE_DELETE';

    // ============================================
    // ENTRÉES (ENTRY LOG)
    // ============================================
    public const ENTRY_LOG_VIEW = 'ENTRY_LOG_VIEW';
    public const ENTRY_LOG_CREATE = 'ENTRY_LOG_CREATE';
    public const ENTRY_LOG_ADMIN = 'ENTRY_LOG_ADMIN';

    // ============================================
    // CONSIGNES
    // ============================================
    public const CONSIGNE_VIEW = 'CONSIGNE_VIEW';
    public const CONSIGNE_CREATE = 'CONSIGNE_CREATE';
    public const CONSIGNE_VALIDATE = 'CONSIGNE_VALIDATE';

    // ============================================
    // ADMIN GÉNÉRAL
    // ============================================
    public const ADMIN_DASHBOARD = 'ADMIN_DASHBOARD';
    public const ADMIN_SETTINGS = 'ADMIN_SETTINGS';
    public const ACTION_LOG_VIEW = 'ACTION_LOG_VIEW';

    // ============================================
    // CONTRÔLE NICOLLIN
    // ============================================
    public const NICOLIN_VIEW = 'NICOLIN_VIEW';
    public const NICOLIN_CREATE = 'NICOLIN_CREATE';

    // ============================================
    // BLOCAGE CAMION
    // ============================================
    public const TRUCK_BLOCKAGE_VIEW = 'TRUCK_BLOCKAGE_VIEW';
    public const TRUCK_BLOCKAGE_CREATE = 'TRUCK_BLOCKAGE_CREATE';

    // ============================================
    // VÉLOS
    // ============================================
    public const BIKE_CONTROL_VIEW = 'BIKE_CONTROL_VIEW';
    public const BIKE_CONTROL_CREATE = 'BIKE_CONTROL_CREATE';

    // ============================================
    // PARKING
    // ============================================
    public const PARKING_VIEW = 'PARKING_VIEW';
    public const PARKING_CREATE = 'PARKING_CREATE';

    // ============================================
    // BONS D'INTERVENTION
    // ============================================
    public const BON_INTERVENTION_VIEW = 'BON_INTERVENTION_VIEW';
    public const BON_INTERVENTION_CREATE = 'BON_INTERVENTION_CREATE';
    public const BON_INTERVENTION_ADMIN = 'BON_INTERVENTION_ADMIN';

    // ============================================
    // CLIENTS
    // ============================================
    public const CLIENT_VIEW = 'CLIENT_VIEW';
    public const CLIENT_CREATE = 'CLIENT_CREATE';
    public const CLIENT_EDIT = 'CLIENT_EDIT';
    public const CLIENT_DELETE = 'CLIENT_DELETE';

    // ============================================
    // CONTRÔLE INCENDIE
    // ============================================
    public const FIRE_CONTROL_VIEW = 'FIRE_CONTROL_VIEW';
    public const FIRE_CONTROL_CREATE = 'FIRE_CONTROL_CREATE';
    public const FIRE_EQUIPMENT_CREATE = 'FIRE_EQUIPMENT_CREATE';
    public const FIRE_EQUIPMENT_EDIT = 'FIRE_EQUIPMENT_EDIT';
    public const FIRE_EQUIPMENT_DELETE = 'FIRE_EQUIPMENT_DELETE';
    public const FIRE_TYPE_ADMIN = 'FIRE_TYPE_ADMIN';

    // ============================================
    // QR CODE URGENCE
    // ============================================
    public const EMERGENCY_QR_VIEW = 'EMERGENCY_QR_VIEW';
    public const EMERGENCY_QR_CREATE = 'EMERGENCY_QR_CREATE';
    public const EMERGENCY_QR_ADMIN = 'EMERGENCY_QR_ADMIN';
    public const EMERGENCY_QR_ALERTS_VIEW = 'EMERGENCY_QR_ALERTS_VIEW';
    public const EMERGENCY_QR_ALERTS_ACKNOWLEDGE = 'EMERGENCY_QR_ALERTS_ACKNOWLEDGE';

    // ============================================
    // PARTAGE DE FICHIERS
    // ============================================
    public const SHARED_FILE_VIEW = 'SHARED_FILE_VIEW';
    public const SHARED_FILE_CREATE = 'SHARED_FILE_CREATE';

    // ============================================
    // ACCÈS RAPIDE
    // ============================================
    public const QUICK_ACCESS_MANAGE = 'QUICK_ACCESS_MANAGE';

    /**
     * Retourne toutes les permissions groupées par module.
     * Utilisé pour l'interface d'administration des permissions.
     */
    public static function getGrouped(): array
    {
        return [
            'Clés' => [
                self::KEY_VIEW => 'Voir les clés',
                self::KEY_LOAN => 'Emprunter une clé',
                self::KEY_RETURN => 'Retourner une clé',
                self::KEY_ADMIN_VIEW => 'Admin: Voir les clés',
                self::KEY_ADMIN_CREATE => 'Admin: Créer une clé',
                self::KEY_ADMIN_EDIT => 'Admin: Modifier une clé',
                self::KEY_ADMIN_DELETE => 'Admin: Supprimer une clé',
            ],
            'SOS / Panic' => [
                self::SOS_TRIGGER => 'Déclencher une alerte SOS',
                self::SOS_VIEW_ALERTS => 'Voir les alertes SOS',
                self::SOS_ACKNOWLEDGE => 'Acquitter une alerte SOS',
                self::SOS_HISTORY => 'Voir l\'historique SOS',
            ],
            'Main Courante' => [
                self::MAINLOG_VIEW => 'Voir la main courante',
                self::MAINLOG_CREATE => 'Créer une entrée',
                self::MAINLOG_CLOSE => 'Clôturer une entrée',
                self::MAINLOG_ADMIN_VIEW => 'Admin: Voir toutes les entrées',
            ],
            'Rapports d\'Incident' => [
                self::INCIDENT_VIEW => 'Voir les rapports',
                self::INCIDENT_CREATE => 'Créer un rapport',
                self::INCIDENT_ADMIN_VIEW => 'Admin: Voir tous les rapports',
            ],
            'Tâches' => [
                self::TASK_VIEW => 'Voir les tâches',
                self::TASK_START => 'Démarrer une tâche',
                self::TASK_STOP => 'Arrêter une tâche',
                self::TASK_ADMIN_VIEW => 'Admin: Voir les tâches',
                self::TASK_ADMIN_CREATE => 'Admin: Créer une tâche',
                self::TASK_ADMIN_EDIT => 'Admin: Modifier une tâche',
                self::TASK_ADMIN_DELETE => 'Admin: Supprimer une tâche',
            ],
            'Consommables' => [
                self::CONSUMABLE_VIEW => 'Voir les consommables',
                self::CONSUMABLE_USAGE => 'Enregistrer une utilisation',
                self::CONSUMABLE_CREATE => 'Créer un consommable',
                self::CONSUMABLE_EDIT => 'Modifier un consommable',
                self::CONSUMABLE_DELETE => 'Supprimer un consommable',
            ],
            'Planning' => [
                self::PLANNING_VIEW => 'Voir son planning',
                self::PLANNING_VIEW_ALL => 'Voir tous les plannings',
                self::PLANNING_CREATE => 'Créer un shift',
                self::PLANNING_EDIT => 'Modifier un shift',
                self::PLANNING_DELETE => 'Supprimer un shift',
                self::PLANNING_EXPORT => 'Exporter le planning',
            ],
            'Congés' => [
                self::TIMEOFF_VIEW => 'Voir ses congés',
                self::TIMEOFF_CREATE => 'Demander un congé',
                self::TIMEOFF_APPROVE => 'Approuver un congé',
                self::TIMEOFF_REJECT => 'Refuser un congé',
            ],
            'Admin Utilisateurs' => [
                self::ADMIN_USERS_VIEW => 'Voir les utilisateurs',
                self::ADMIN_USERS_CREATE => 'Créer un utilisateur',
                self::ADMIN_USERS_EDIT => 'Modifier un utilisateur',
                self::ADMIN_USERS_DELETE => 'Supprimer un utilisateur',
                self::ADMIN_USERS_TOGGLE => 'Activer/Désactiver un compte',
                self::ADMIN_USERS_RESET_2FA => 'Réinitialiser le 2FA',
            ],
            'Rondes' => [
                self::PATROL_VIEW => 'Voir les rondes',
                self::PATROL_START => 'Démarrer une ronde',
                self::PATROL_CHECKPOINT => 'Scanner un checkpoint',
                self::PATROL_ADMIN_VIEW => 'Admin: Voir les rondes',
                self::PATROL_ADMIN_CREATE => 'Admin: Créer une ronde',
                self::PATROL_ADMIN_EDIT => 'Admin: Modifier une ronde',
            ],
            'Boutique' => [
                self::BOUTIQUE_VIEW => 'Voir la boutique',
                self::BOUTIQUE_ORDER => 'Commander un article',
                self::BOUTIQUE_ADMIN => 'Admin: Gérer la boutique',
            ],
            'Caisse' => [
                self::CASH_VIEW => 'Voir la caisse',
                self::CASH_OPERATE => 'Opérer la caisse',
                self::CASH_ADMIN => 'Admin: Gérer la caisse',
                self::CASH_CLOSE => 'Clôturer la caisse',
            ],
            'Interdictions Chauffeurs' => [
                self::DRIVER_BAN_VIEW => 'Voir les interdictions',
                self::DRIVER_BAN_CREATE => 'Créer une interdiction',
                self::DRIVER_BAN_ADMIN => 'Admin: Gérer les interdictions',
            ],
            'Contrôles' => [
                self::CONTROLE_VIEW => 'Voir les contrôles',
                self::CONTROLE_CREATE => 'Créer un contrôle',
                self::CONTROLE_ADMIN => 'Admin: Gérer les contrôles',
            ],
            'Sites' => [
                self::SITE_VIEW => 'Voir les sites',
                self::SITE_CREATE => 'Créer un site',
                self::SITE_EDIT => 'Modifier un site',
                self::SITE_DELETE => 'Supprimer un site',
            ],
            'Entrées' => [
                self::ENTRY_LOG_VIEW => 'Voir les entrées',
                self::ENTRY_LOG_CREATE => 'Créer une entrée',
                self::ENTRY_LOG_ADMIN => 'Admin: Gérer les entrées',
            ],
            'Consignes' => [
                self::CONSIGNE_VIEW => 'Voir les consignes',
                self::CONSIGNE_CREATE => 'Créer une consigne',
                self::CONSIGNE_VALIDATE => 'Valider une consigne',
            ],
            'Administration' => [
                self::ADMIN_DASHBOARD => 'Accès au dashboard admin',
                self::ADMIN_SETTINGS => 'Paramètres système',
                self::ACTION_LOG_VIEW => 'Voir les logs d\'action',
            ],
            'Contrôle Nicollin' => [
                self::NICOLIN_VIEW => 'Voir les contrôles Nicollin',
                self::NICOLIN_CREATE => 'Créer un contrôle Nicollin',
            ],
            'Blocage Camion' => [
                self::TRUCK_BLOCKAGE_VIEW => 'Voir les blocages',
                self::TRUCK_BLOCKAGE_CREATE => 'Créer un blocage',
            ],
            'Vélos' => [
                self::BIKE_CONTROL_VIEW => 'Voir les contrôles vélos',
                self::BIKE_CONTROL_CREATE => 'Créer un contrôle vélo',
            ],
            'Parking' => [
                self::PARKING_VIEW => 'Voir le parking',
                self::PARKING_CREATE => 'Créer une entrée parking',
            ],
            'Bons d\'Intervention' => [
                self::BON_INTERVENTION_VIEW => 'Voir les bons',
                self::BON_INTERVENTION_CREATE => 'Créer un bon',
                self::BON_INTERVENTION_ADMIN => 'Admin: Gérer les bons',
            ],
            'Clients' => [
                self::CLIENT_VIEW => 'Voir les clients',
                self::CLIENT_CREATE => 'Créer un client',
                self::CLIENT_EDIT => 'Modifier un client',
                self::CLIENT_DELETE => 'Supprimer un client',
            ],
            'Contrôle Incendie' => [
                self::FIRE_CONTROL_VIEW => 'Voir les équipements incendie',
                self::FIRE_CONTROL_CREATE => 'Effectuer un contrôle',
                self::FIRE_EQUIPMENT_CREATE => 'Ajouter un équipement',
                self::FIRE_EQUIPMENT_EDIT => 'Modifier un équipement',
                self::FIRE_EQUIPMENT_DELETE => 'Supprimer un équipement',
                self::FIRE_TYPE_ADMIN => 'Gérer les types d\'équipements',
            ],
            'QR Code Urgence' => [
                self::EMERGENCY_QR_VIEW => 'Voir les QR codes d\'urgence',
                self::EMERGENCY_QR_CREATE => 'Créer un QR code d\'urgence',
                self::EMERGENCY_QR_ADMIN => 'Admin: Gérer les QR codes',
                self::EMERGENCY_QR_ALERTS_VIEW => 'Voir les alertes d\'urgence',
                self::EMERGENCY_QR_ALERTS_ACKNOWLEDGE => 'Acquitter une alerte d\'urgence',
            ],
            'Partage de Fichiers' => [
                self::SHARED_FILE_VIEW => 'Voir les fichiers partagés',
                self::SHARED_FILE_CREATE => 'Partager un fichier',
            ],
            'Accès Rapide' => [
                self::QUICK_ACCESS_MANAGE => 'Gérer les boutons d\'accès rapide',
            ],
        ];
    }

    /**
     * Retourne toutes les permissions sous forme de tableau simple.
     */
    public static function getAll(): array
    {
        $all = [];
        foreach (self::getGrouped() as $permissions) {
            foreach ($permissions as $permission => $label) {
                $all[$permission] = $label;
            }
        }
        return $all;
    }

    /**
     * Vérifie si une permission existe.
     */
    public static function exists(string $permission): bool
    {
        return array_key_exists($permission, self::getAll());
    }
}
