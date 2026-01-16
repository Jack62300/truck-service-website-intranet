<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use App\Repository\TasksRepository;
use App\Repository\KeyLoanRepository;
use App\Repository\MainLogRepository;
use App\Repository\EntryLogRepository;
use App\Repository\PanicAlertRepository;
use App\Repository\ParkingSpotRepository;
use App\Repository\PhoneNumberRepository;
use App\Repository\IncidentReportRepository;
use App\Repository\ParkingCounterRepository;
use App\Repository\ControleVehiculeRepository;
use App\Repository\ConsumableRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\NicolinCountRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/admin')]
#[IsGranted('ROLE_CHEF_EQUIPE')]
class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    public function index(
        IncidentReportRepository $incidentReportRepo,
        KeyLoanRepository $keyLoanRepo,
        EntryLogRepository $entryLogRepo,
        MainLogRepository $mainLogRepo,
        PhoneNumberRepository $phoneRepo,
        UserRepository $userRepo,
        TasksRepository $tasksRepo,
        ControleVehiculeRepository $controleRepo,
        PanicAlertRepository $panicRepo,
        ParkingSpotRepository $parkingRepo,
        ParkingCounterRepository $parkingCounterRepo,
        ConsumableRepository $consumableRepo,
        RoundExecutionRepository $roundExecutionRepo,
        NicolinCountRepository $nicolinCountRepo
    ): Response
    {
        /**
         * ============================
         * STATISTIQUES RÉELLES
         * ============================
         */

        // Rapports d'incidents
        $totalReports = $incidentReportRepo->count([]);

        // Clés empruntées (non retournées)
        $keysBorrowed = $keyLoanRepo->count(['returnedAt' => null]);

        // Entrées/Sorties aujourd'hui
        $today = new \DateTime('today');
        $entries = $entryLogRepo->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateEntree >= :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();

        $exits = $entryLogRepo->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateSortie >= :today')
            ->andWhere('e.dateSortie IS NOT NULL')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();

        // Main courantes ouvertes
        $openLogs = $mainLogRepo->count(['isClosed' => false]);

        // Numéros de téléphone
        $phoneNumbers = $phoneRepo->count([]);

        // Utilisateurs actifs
        $activeUsers = $userRepo->count(['isActive' => true]);

        // Utilisateurs connectés (dernière connexion dans les 15 dernières minutes)
        $fifteenMinutesAgo = new \DateTimeImmutable('-15 minutes');
        $connectedUsers = $userRepo->createQueryBuilder('u')
            ->where('u.lastLoginAt >= :fifteenMinutes')
            ->andWhere('u.isActive = true')
            ->setParameter('fifteenMinutes', $fifteenMinutesAgo)
            ->orderBy('u.lastLoginAt', 'DESC')
            ->getQuery()
            ->getResult();

        // Utilisateurs non connectés (actifs mais pas connectés récemment)
        $disconnectedUsers = $userRepo->createQueryBuilder('u')
            ->where('u.isActive = true')
            ->andWhere('u.lastLoginAt IS NULL OR u.lastLoginAt < :fifteenMinutes')
            ->setParameter('fifteenMinutes', $fifteenMinutesAgo)
            ->orderBy('u.prenom', 'ASC')
            ->getQuery()
            ->getResult();

        // Tâches en cours (technicalSummary = EN_COURS)
        $activeTasks = $tasksRepo->count(['technicalSummary' => 'EN_COURS']);

        // Contrôles véhicules ce mois
        $firstDayOfMonth = new \DateTime('first day of this month');
        $controleThisMonth = $controleRepo->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.dateControle >= :firstDay')
            ->setParameter('firstDay', $firstDayOfMonth)
            ->getQuery()
            ->getSingleScalarResult();

        // Alertes Panic non résolues (resolvedAt = null)
        $activePanicAlerts = $panicRepo->count(['resolvedAt' => null]);

        // Consommables avec stock bas
        $lowStockConsumables = count($consumableRepo->findLowStock());

        // Rondes en cours
        $roundsInProgress = $roundExecutionRepo->count(['status' => 'in_progress']);

        // Rondes aujourd'hui
        $roundsToday = $roundExecutionRepo->createQueryBuilder('re')
            ->select('COUNT(re.id)')
            ->where('re.startedAt >= :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();

        // Comptages Nicolin en attente
        $pendingNicolinCount = $nicolinCountRepo->countPending();

        // STATISTIQUES PARKING (basées sur les compteurs)
        $placesGenerales = $parkingCounterRepo->getOrCreate('places_generales', 190);
        $frigoRestantes = $parkingCounterRepo->getOrCreate('frigo_restantes', 18);
        $placesUrgence = $parkingCounterRepo->getOrCreate('places_urgence', 0);

        $totalGeneral = $placesGenerales->getValue() + $placesUrgence->getValue();
        $placesRestantes = $totalGeneral;

        $stats = [
            'totalReports'       => $totalReports,
            'keysBorrowed'       => $keysBorrowed,
            'entries'            => $entries,
            'exits'              => $exits,
            'openLogs'           => $openLogs,
            'phoneNumbers'       => $phoneNumbers,
            'activeUsers'        => $activeUsers,
            'activeTasks'        => $activeTasks,
            'controleThisMonth'  => $controleThisMonth,
            'activePanicAlerts'  => $activePanicAlerts,
            'lowStockConsumables' => $lowStockConsumables,
            'roundsInProgress'   => $roundsInProgress,
            'roundsToday'        => $roundsToday,
            // Parking stats
            'placesGenerales'    => $placesGenerales->getValue(),
            'frigoRestantes'     => $frigoRestantes->getValue(),
            'placesUrgence'      => $placesUrgence->getValue(),
            'totalGeneral'       => $totalGeneral,
            'placesRestantes'    => $placesRestantes,
        ];

        /**
         * ============================
         * MENUS ORGANISÉS PAR CATÉGORIE
         * ============================
         */

        $menuCategories = [
            'securite' => [
                'title' => 'Sécurité & Alertes',
                'icon' => 'fas fa-shield-alt',
                'color' => 'danger',
                'items' => [
                    ['label' => 'Alertes SOS', 'route' => 'admin_panic_dashboard', 'icon' => 'fas fa-exclamation-triangle', 'badge' => $activePanicAlerts > 0 ? $activePanicAlerts : null],
                    ['label' => 'Rapports incidents', 'route' => 'admin_incident_report_index', 'icon' => 'fas fa-file-alt'],
                    ['label' => 'Contrôles véhicules', 'route' => 'admin_controle_index', 'icon' => 'fas fa-car'],
                    ['label' => 'Contrôles vélos', 'route' => 'bike_control_index', 'icon' => 'fas fa-bicycle'],
                ],
            ],
            'rondes' => [
                'title' => 'Rondes de Patrouille',
                'icon' => 'fas fa-route',
                'color' => 'success',
                'items' => [
                    ['label' => 'Historique rondes', 'route' => 'admin_round_history', 'icon' => 'fas fa-clipboard-list', 'badge' => $roundsInProgress > 0 ? $roundsInProgress : null],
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
                    ['label' => 'Main courante', 'route' => 'admin_mainlog_index', 'icon' => 'fas fa-book', 'badge' => $openLogs > 0 ? $openLogs : null],
                    ['label' => 'Gestion des clés', 'route' => 'admin_key_index', 'icon' => 'fas fa-key', 'badge' => $keysBorrowed > 0 ? $keysBorrowed : null],
                    ['label' => 'Tâches', 'route' => 'admin_tasks_index', 'icon' => 'fas fa-tasks', 'badge' => $activeTasks > 0 ? $activeTasks : null],
                    ['label' => 'Historique tâches', 'route' => 'admin_tasks_history', 'icon' => 'fas fa-history'],
                ],
            ],
            'logistique' => [
                'title' => 'Parking & Stock',
                'icon' => 'fas fa-warehouse',
                'color' => 'teal',
                'items' => [
                    ['label' => 'Consommables', 'route' => 'consumable_index', 'icon' => 'fas fa-boxes', 'badge' => $lowStockConsumables > 0 ? $lowStockConsumables : null],
                    ['label' => 'Caisse', 'route' => 'app_admin_cash_register_index', 'icon' => 'fas fa-cash-register'],
                    ['label' => 'Comptage Nicolin', 'route' => 'admin_nicolin_count_index', 'icon' => 'fas fa-cube', 'badge' => $pendingNicolinCount > 0 ? $pendingNicolinCount : null],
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
