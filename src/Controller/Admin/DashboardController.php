<?php

namespace App\Controller\Admin;

use App\Security\Permission;
use App\Service\DashboardStatsService;
use App\Service\TravisApiService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin')]
class DashboardController extends AbstractController
{
    public function __construct(
        private TranslatorInterface $translator
    ) {}

    #[Route('/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted(Permission::ADMIN_DASHBOARD)]
    public function index(DashboardStatsService $statsService, TravisApiService $travisApi): Response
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

        $t = $this->translator;

        $menuCategories = [
            'planning' => [
                'title' => $t->trans('admin_menu.planning.title'),
                'icon' => 'fas fa-calendar-alt',
                'color' => 'info',
                'items' => [
                    ['label' => $t->trans('admin_menu.planning.general_planning'), 'route' => 'planning_calendar', 'icon' => 'fas fa-calendar'],
                    ['label' => $t->trans('admin_menu.planning.admin_planning'), 'route' => 'planning_admin_index', 'icon' => 'fas fa-calendar-alt'],
                    ['label' => $t->trans('admin_menu.planning.validate_vacations'), 'route' => 'time_off_pending', 'icon' => 'fas fa-clock'],
                    ['label' => $t->trans('admin_menu.planning.planning_stats'), 'route' => 'planning_stats_index', 'icon' => 'fas fa-chart-bar'],
                    ['label' => $t->trans('admin_menu.planning.vacation_balances'), 'route' => 'time_off_balance_index', 'icon' => 'fas fa-calendar-check'],
                ],
            ],
            'surveillance' => [
                'title' => $t->trans('admin_menu.surveillance.title'),
                'icon' => 'fas fa-building',
                'color' => 'warning',
                'items' => [
                    ['label' => $t->trans('admin_menu.surveillance.clients'), 'route' => 'admin_clients_index', 'icon' => 'fas fa-building'],
                    ['label' => $t->trans('admin_menu.surveillance.sites'), 'route' => 'admin_sites_index', 'icon' => 'fas fa-map-marker-alt'],
                    ['label' => $t->trans('admin_menu.surveillance.intervention_orders'), 'route' => 'admin_bon_intervention_index', 'icon' => 'fas fa-file-signature'],
                ],
            ],
            'securite' => [
                'title' => $t->trans('admin_menu.security.title'),
                'icon' => 'fas fa-shield-alt',
                'color' => 'danger',
                'items' => [
                    ['label' => $t->trans('admin_menu.security.sos_alerts'), 'route' => 'admin_panic_dashboard', 'icon' => 'fas fa-exclamation-triangle', 'badge' => $stats['activePanicAlerts'] > 0 ? $stats['activePanicAlerts'] : null],
                    ['label' => $t->trans('admin_menu.security.incident_reports'), 'route' => 'admin_incident_report_index', 'icon' => 'fas fa-file-alt'],
                    ['label' => $t->trans('admin_menu.security.emergency_qr_codes'), 'route' => 'admin_emergency_qr', 'icon' => 'fas fa-qrcode'],
                    ['label' => $t->trans('admin_menu.security.emergency_alerts'), 'route' => 'admin_emergency_alerts', 'icon' => 'fas fa-bell'],
                ],
            ],
            'rondes' => [
                'title' => $t->trans('admin_menu.rounds.title'),
                'icon' => 'fas fa-route',
                'color' => 'success',
                'items' => [
                    ['label' => $t->trans('admin_menu.rounds.history'), 'route' => 'admin_round_history', 'icon' => 'fas fa-clipboard-list', 'badge' => $stats['roundsInProgress'] > 0 ? $stats['roundsInProgress'] : null],
                    ['label' => $t->trans('admin_menu.rounds.scheduled'), 'route' => 'admin_scheduled_rounds', 'icon' => 'fas fa-calendar-alt'],
                    ['label' => $t->trans('admin_menu.rounds.routes'), 'route' => 'admin_patrol_routes', 'icon' => 'fas fa-map-signs'],
                    ['label' => $t->trans('admin_menu.rounds.checkpoints'), 'route' => 'admin_checkpoints', 'icon' => 'fas fa-map-marker-alt'],
                ],
            ],
            'operations' => [
                'title' => $t->trans('admin_menu.operations.title'),
                'icon' => 'fas fa-clipboard-check',
                'color' => 'primary',
                'items' => [
                    ['label' => $t->trans('admin_menu.operations.entries_exits'), 'route' => 'admin_entry_log_index', 'icon' => 'fas fa-exchange-alt'],
                    ['label' => $t->trans('admin_menu.operations.mainlog'), 'route' => 'admin_mainlog_index', 'icon' => 'fas fa-book', 'badge' => $stats['openLogs'] > 0 ? $stats['openLogs'] : null],
                    ['label' => $t->trans('admin_menu.operations.keys'), 'route' => 'admin_key_index', 'icon' => 'fas fa-key', 'badge' => $stats['keysBorrowed'] > 0 ? $stats['keysBorrowed'] : null],
                    ['label' => $t->trans('admin_menu.operations.tasks'), 'route' => 'admin_tasks_index', 'icon' => 'fas fa-tasks', 'badge' => $stats['activeTasks'] > 0 ? $stats['activeTasks'] : null],
                    ['label' => $t->trans('admin_menu.operations.tasks_history'), 'route' => 'admin_tasks_history', 'icon' => 'fas fa-history'],
                    ['label' => $t->trans('admin_menu.operations.vehicle_controls'), 'route' => 'admin_controle_index', 'icon' => 'fas fa-car'],
                    ['label' => $t->trans('admin_menu.operations.bike_controls'), 'route' => 'bike_control_index', 'icon' => 'fas fa-bicycle'],
                    ['label' => $t->trans('admin_menu.operations.fire_control'), 'route' => 'admin_fire_controls_index', 'icon' => 'fas fa-fire-extinguisher'],
                ],
            ],
            'logistique' => [
                'title' => $t->trans('admin_menu.logistics.title'),
                'icon' => 'fas fa-warehouse',
                'color' => 'teal',
                'items' => [
                    ['label' => $t->trans('admin_menu.logistics.consumables'), 'route' => 'consumable_index', 'icon' => 'fas fa-boxes', 'badge' => $stats['lowStockConsumables'] > 0 ? $stats['lowStockConsumables'] : null],
                    ['label' => $t->trans('admin_menu.logistics.cash_register'), 'route' => 'app_admin_cash_register_index', 'icon' => 'fas fa-cash-register'],
                    ['label' => $t->trans('admin_menu.logistics.nicolin_count'), 'route' => 'admin_nicolin_count_index', 'icon' => 'fas fa-cube', 'badge' => $stats['pendingNicolinCount'] > 0 ? $stats['pendingNicolinCount'] : null],
                ],
            ],
            'communication' => [
                'title' => $t->trans('admin_menu.communication.title'),
                'icon' => 'fas fa-comments',
                'color' => 'purple',
                'items' => [
                    ['label' => $t->trans('admin_menu.communication.phones'), 'route' => 'admin_phone_index', 'icon' => 'fas fa-phone'],
                    ['label' => $t->trans('admin_menu.communication.push_notifications'), 'route' => 'admin_notifications_index', 'icon' => 'fas fa-bell'],
                    ['label' => $t->trans('admin_menu.communication.email_contacts'), 'route' => 'admin_email_contact_index', 'icon' => 'fas fa-envelope'],
                    ['label' => $t->trans('admin_menu.communication.send_email'), 'route' => 'admin_email_index', 'icon' => 'fas fa-paper-plane'],
                ],
            ],
            'utilisateurs' => [
                'title' => $t->trans('admin_menu.users.title'),
                'icon' => 'fas fa-users-cog',
                'color' => 'indigo',
                'items' => [
                    ['label' => $t->trans('admin_menu.users.user_management'), 'route' => 'admin_users_index', 'icon' => 'fas fa-users'],
                    ['label' => $t->trans('admin_menu.users.functions'), 'route' => 'admin_fonctions_index', 'icon' => 'fas fa-user-tie'],
                    ['label' => $t->trans('admin_menu.users.bans'), 'route' => 'admin_driver_ban_index', 'icon' => 'fas fa-ban'],
                    ['label' => 'Fichiers partagés', 'route' => 'admin_shared_file_index', 'icon' => 'fas fa-share-alt'],
                ],
            ],
            'boutique' => [
                'title' => $t->trans('admin_menu.shop.title'),
                'icon' => 'fas fa-store',
                'color' => 'pink',
                'items' => [
                    ['label' => $t->trans('admin_menu.shop.orders'), 'route' => 'admin_boutique_commandes', 'icon' => 'fas fa-shopping-cart'],
                    ['label' => $t->trans('admin_menu.shop.articles'), 'route' => 'admin_boutique_articles', 'icon' => 'fas fa-boxes-stacked'],
                ],
            ],
            'configuration' => [
                'title' => $t->trans('admin_menu.config.title'),
                'icon' => 'fas fa-cogs',
                'color' => 'gray',
                'items' => [
                    ['label' => $t->trans('admin_menu.config.quick_access'), 'route' => 'admin_quick_access_index', 'icon' => 'fas fa-bolt'],
                    ['label' => $t->trans('admin_menu.config.parking_rates'), 'route' => 'admin_parking_rate_index', 'icon' => 'fas fa-parking'],
                    ['label' => $t->trans('admin_menu.config.shift_hours'), 'route' => 'admin_shift_config_index', 'icon' => 'fas fa-clock'],
                    ['label' => $t->trans('admin_menu.config.categories'), 'route' => 'admin_category_index', 'icon' => 'fas fa-tags'],
                    ['label' => $t->trans('admin_menu.config.task_templates'), 'route' => 'admin_task_templates_index', 'icon' => 'fas fa-layer-group'],
                    ['label' => $t->trans('admin_menu.config.entry_types'), 'route' => 'admin_entry_type_index', 'icon' => 'fas fa-list'],
                    ['label' => $t->trans('admin_menu.config.motifs'), 'route' => 'admin_entry_motif_index', 'icon' => 'fas fa-clipboard-list'],
                    ['label' => $t->trans('admin_menu.config.fire_equipment_types'), 'route' => 'admin_fire_types_index', 'icon' => 'fas fa-fire'],
                    ['label' => $t->trans('admin_menu.config.fire_equipment'), 'route' => 'admin_fire_equipments_index', 'icon' => 'fas fa-fire-extinguisher'],
                    ['label' => $t->trans('admin_menu.config.system_logs'), 'route' => 'admin_action_log_index', 'icon' => 'fas fa-server'],
                    ['label' => 'Analytics', 'route' => 'admin_analytics', 'icon' => 'fas fa-chart-line'],
                    ['label' => 'Types de blocage', 'route' => 'admin_blockage_type_index', 'icon' => 'fas fa-truck'],
                    ['label' => 'Travis Parking', 'route' => 'admin_travis_dashboard', 'icon' => 'fas fa-truck'],
                ],
            ],
        ];

        if ($this->isGranted('ROLE_DEV')) {
            $menuCategories['developpeur'] = [
                'title' => 'Développeur',
                'icon' => 'fas fa-terminal',
                'color' => 'cyan',
                'items' => [
                    ['label' => 'Monitoring Serveur', 'route' => 'admin_dev_dashboard', 'icon' => 'fas fa-server'],
                    ['label' => 'Gestion tickets', 'route' => 'admin_ticket_index', 'icon' => 'fas fa-ticket-alt'],
                    ['label' => 'Catégories tickets', 'route' => 'admin_ticket_category_index', 'icon' => 'fas fa-tags'],
                ],
            ];
        }

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'menuCategories' => $menuCategories,
            'connectedUsers' => $connectedUsers,
            'disconnectedUsers' => $disconnectedUsers,
            'travisConfigured' => $travisApi->isConfigured(),
        ]);
    }
}
