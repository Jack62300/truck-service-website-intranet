<?php

namespace App\Controller\Admin;

use App\Security\Permission;
use App\Service\DashboardStatsService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/admin')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted(Permission::ADMIN_DASHBOARD)]
    public function index(DashboardStatsService $statsService): Response
    {
        // Get cached statistics
        $stats = $statsService->getStats();

        // Get real-time user data (never cached)
        $connectedUsers = $statsService->getConnectedUsers();
        $disconnectedUsers = $statsService->getDisconnectedUsers();

        /**
         * ============================
         * MENUS ORGANISÉS PAR CATÉGORIE
         * ============================
         */

        $menuCategories = [
            'planning' => [
                'title' => 'Planning & Congés',
                'icon' => 'fas fa-calendar-alt',
                'color' => 'info',
                'items' => [
                    ['label' => 'Planning Admin', 'route' => 'planning_admin_index', 'icon' => 'fas fa-calendar-alt'],
                    ['label' => 'Valider Congés', 'route' => 'time_off_pending', 'icon' => 'fas fa-clock'],
                    ['label' => 'Statistiques Planning', 'route' => 'planning_stats_index', 'icon' => 'fas fa-chart-bar'],
                    ['label' => 'Soldes de Congés', 'route' => 'time_off_balance_index', 'icon' => 'fas fa-calendar-check'],
                ],
            ],
            'surveillance' => [
                'title' => 'Clients & Sites',
                'icon' => 'fas fa-building',
                'color' => 'warning',
                'items' => [
                    ['label' => 'Clients / Télésurveillance', 'route' => 'admin_clients_index', 'icon' => 'fas fa-building'],
                    ['label' => 'Sites de surveillance', 'route' => 'admin_sites_index', 'icon' => 'fas fa-map-marker-alt'],
                    ['label' => 'Bons d\'intervention', 'route' => 'admin_bon_intervention_index', 'icon' => 'fas fa-file-signature'],
                ],
            ],
            'securite' => [
                'title' => 'Sécurité & Alertes',
                'icon' => 'fas fa-shield-alt',
                'color' => 'danger',
                'items' => [
                    ['label' => 'Alertes SOS', 'route' => 'admin_panic_dashboard', 'icon' => 'fas fa-exclamation-triangle', 'badge' => $stats['activePanicAlerts'] > 0 ? $stats['activePanicAlerts'] : null],
                    ['label' => 'Rapports incidents', 'route' => 'admin_incident_report_index', 'icon' => 'fas fa-file-alt'],
                ],
            ],
            'rondes' => [
                'title' => 'Rondes de Patrouille',
                'icon' => 'fas fa-route',
                'color' => 'success',
                'items' => [
                    ['label' => 'Historique rondes', 'route' => 'admin_round_history', 'icon' => 'fas fa-clipboard-list', 'badge' => $stats['roundsInProgress'] > 0 ? $stats['roundsInProgress'] : null],
                    ['label' => 'Rondes planifiées', 'route' => 'admin_scheduled_rounds', 'icon' => 'fas fa-calendar-alt'],
                    ['label' => 'Parcours', 'route' => 'admin_patrol_routes', 'icon' => 'fas fa-map-signs'],
                    ['label' => 'Points de contrôle', 'route' => 'admin_checkpoints', 'icon' => 'fas fa-map-marker-alt'],
                ],
            ],
            'operations' => [
                'title' => 'Opérations',
                'icon' => 'fas fa-clipboard-check',
                'color' => 'primary',
                'items' => [
                    ['label' => 'Entrées / Sorties', 'route' => 'admin_entry_log_index', 'icon' => 'fas fa-exchange-alt'],
                    ['label' => 'Main courante', 'route' => 'admin_mainlog_index', 'icon' => 'fas fa-book', 'badge' => $stats['openLogs'] > 0 ? $stats['openLogs'] : null],
                    ['label' => 'Gestion des clés', 'route' => 'admin_key_index', 'icon' => 'fas fa-key', 'badge' => $stats['keysBorrowed'] > 0 ? $stats['keysBorrowed'] : null],
                    ['label' => 'Tâches', 'route' => 'admin_tasks_index', 'icon' => 'fas fa-tasks', 'badge' => $stats['activeTasks'] > 0 ? $stats['activeTasks'] : null],
                    ['label' => 'Historique tâches', 'route' => 'admin_tasks_history', 'icon' => 'fas fa-history'],
                    ['label' => 'Contrôles véhicules', 'route' => 'admin_controle_index', 'icon' => 'fas fa-car'],
                    ['label' => 'Contrôles vélos', 'route' => 'bike_control_index', 'icon' => 'fas fa-bicycle'],
                    ['label' => 'Contrôle incendie', 'route' => 'admin_fire_controls_index', 'icon' => 'fas fa-fire-extinguisher'],
                ],
            ],
            'logistique' => [
                'title' => 'Parking & Stock',
                'icon' => 'fas fa-warehouse',
                'color' => 'teal',
                'items' => [
                    ['label' => 'Consommables', 'route' => 'consumable_index', 'icon' => 'fas fa-boxes', 'badge' => $stats['lowStockConsumables'] > 0 ? $stats['lowStockConsumables'] : null],
                    ['label' => 'Caisse', 'route' => 'app_admin_cash_register_index', 'icon' => 'fas fa-cash-register'],
                    ['label' => 'Comptage Nicolin', 'route' => 'admin_nicolin_count_index', 'icon' => 'fas fa-cube', 'badge' => $stats['pendingNicolinCount'] > 0 ? $stats['pendingNicolinCount'] : null],
                ],
            ],
            'communication' => [
                'title' => 'Communication',
                'icon' => 'fas fa-comments',
                'color' => 'purple',
                'items' => [
                    ['label' => 'Téléphones', 'route' => 'admin_phone_index', 'icon' => 'fas fa-phone'],
                    ['label' => 'Notifications Push', 'route' => 'admin_notifications_index', 'icon' => 'fas fa-bell'],
                    ['label' => 'Contacts Email', 'route' => 'admin_email_contact_index', 'icon' => 'fas fa-envelope'],
                ],
            ],
            'utilisateurs' => [
                'title' => 'Utilisateurs',
                'icon' => 'fas fa-users-cog',
                'color' => 'indigo',
                'items' => [
                    ['label' => 'Gestion utilisateurs', 'route' => 'admin_users_index', 'icon' => 'fas fa-users'],
                    ['label' => 'Fonctions', 'route' => 'admin_fonctions_index', 'icon' => 'fas fa-user-tie'],
                    ['label' => 'Bannissements', 'route' => 'admin_driver_ban_index', 'icon' => 'fas fa-ban'],
                ],
            ],
            'boutique' => [
                'title' => 'Boutique',
                'icon' => 'fas fa-store',
                'color' => 'pink',
                'items' => [
                    ['label' => 'Commandes', 'route' => 'admin_boutique_commandes', 'icon' => 'fas fa-shopping-cart'],
                    ['label' => 'Articles', 'route' => 'admin_boutique_articles', 'icon' => 'fas fa-boxes-stacked'],
                ],
            ],
            'configuration' => [
                'title' => 'Configuration',
                'icon' => 'fas fa-cogs',
                'color' => 'gray',
                'items' => [
                    ['label' => 'Horaires postes', 'route' => 'admin_shift_config_index', 'icon' => 'fas fa-clock'],
                    ['label' => 'Catégories', 'route' => 'admin_category_index', 'icon' => 'fas fa-tags'],
                    ['label' => 'Templates tâches', 'route' => 'admin_task_templates_index', 'icon' => 'fas fa-layer-group'],
                    ['label' => 'Types d\'entrée', 'route' => 'admin_entry_type_index', 'icon' => 'fas fa-list'],
                    ['label' => 'Motifs', 'route' => 'admin_entry_motif_index', 'icon' => 'fas fa-clipboard-list'],
                    ['label' => 'Types équip. incendie', 'route' => 'admin_fire_types_index', 'icon' => 'fas fa-fire'],
                    ['label' => 'Équipements incendie', 'route' => 'admin_fire_equipments_index', 'icon' => 'fas fa-fire-extinguisher'],
                    ['label' => 'Logs système', 'route' => 'admin_action_log_index', 'icon' => 'fas fa-server'],
                ],
            ],
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'menuCategories' => $menuCategories,
            'connectedUsers' => $connectedUsers,
            'disconnectedUsers' => $disconnectedUsers,
        ]);
    }
}
