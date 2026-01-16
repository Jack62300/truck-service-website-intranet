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
        ConsumableRepository $consumableRepo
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

        // Main courantes fermées
        $closedLogs = $mainLogRepo->count(['isClosed' => true]);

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

        // STATISTIQUES PARKING (basées sur les compteurs)
        $placesGenerales = $parkingCounterRepo->getOrCreate('places_generales', 190);
        $frigoRestantes = $parkingCounterRepo->getOrCreate('frigo_restantes', 18);
        $placesUrgence = $parkingCounterRepo->getOrCreate('places_urgence', 0);

        $totalGeneral = $placesGenerales->getValue() + $placesUrgence->getValue();
        $placesRestantes = $totalGeneral;
        $placesOccupees = 0;
        $frigoOccupees = 0;

        $stats = [
            'totalReports'       => $totalReports,
            'keysBorrowed'       => $keysBorrowed,
            'entries'            => $entries,
            'exits'              => $exits,
            'closedLogs'         => $closedLogs,
            'phoneNumbers'       => $phoneNumbers,
            'activeUsers'        => $activeUsers,
            'activeTasks'        => $activeTasks,
            'controleThisMonth'  => $controleThisMonth,
            'activePanicAlerts'  => $activePanicAlerts,
            'lowStockConsumables' => $lowStockConsumables,
            // Parking stats
            'placesGenerales'    => $placesGenerales->getValue(),
            'frigoRestantes'     => $frigoRestantes->getValue(),
            'placesUrgence'      => $placesUrgence->getValue(),
            'totalGeneral'       => $totalGeneral,
            'placesRestantes'    => $placesRestantes,
            'placesOccupees'     => $placesOccupees,
            'frigoOccupees'      => $frigoOccupees,
        ];

        /**
         * ============================
         * MENU ADMIN & GESTION
         * ============================
         */

        // Menu Administration (Jaune)
        $menuAdmin = [
            ['label' => 'Contrôles véhicules', 'route' => 'admin_controle_index', 'icon' => 'fas fa-car'],
            ['label' => 'Entrées / Sorties', 'route' => 'admin_entry_log_index', 'icon' => 'fas fa-exchange-alt'],
            ['label' => 'Rapports incidents', 'route' => 'admin_incident_report_index', 'icon' => 'fas fa-file-alt'],
            ['label' => 'Gestion des clés', 'route' => 'admin_key_index', 'icon' => 'fas fa-key'],
            ['label' => 'Main courante', 'route' => 'admin_mainlog_index', 'icon' => 'fas fa-book'],
            ['label' => 'Téléphones', 'route' => 'admin_phone_index', 'icon' => 'fas fa-phone'],
            ['label' => 'Tâches', 'route' => 'admin_tasks_index', 'icon' => 'fas fa-tasks'],
            ['label' => 'Historique tâches', 'route' => 'admin_tasks_history', 'icon' => 'fas fa-history'],
            ['label' => 'Parcours de rondes', 'route' => 'admin_patrol_routes', 'icon' => 'fas fa-route'],
            ['label' => 'Points de contrôle', 'route' => 'admin_checkpoints', 'icon' => 'fas fa-map-marker-alt'],
            ['label' => 'Rondes planifiées', 'route' => 'admin_scheduled_rounds', 'icon' => 'fas fa-clock'],
            ['label' => 'Historique rondes', 'route' => 'admin_round_history', 'icon' => 'fas fa-history'],
            ['label' => 'Utilisateurs', 'route' => 'admin_users_index', 'icon' => 'fas fa-users'],
            ['label' => 'Consommables', 'route' => 'consumable_index', 'icon' => 'fas fa-boxes'],
            ['label' => 'Notifications Push', 'route' => 'admin_notifications_index', 'icon' => 'fas fa-bell'],
            ['label' => 'Alertes SOS', 'route' => 'admin_panic_dashboard', 'icon' => 'fas fa-exclamation-triangle'],
            ['label' => 'Gestion Commandes', 'route' => 'admin_boutique_commandes', 'icon' => 'fas fa-clipboard-list'],
            ['label' => 'Logs Site', 'route' => 'admin_action_log_index', 'icon' => 'fas fa-history'],
        ];

        // Menu Gestion (Bleu)
        $menuGestion = [
            ['label' => 'Catégories', 'route' => 'admin_category_index', 'icon' => 'fas fa-tags'],
            ['label' => 'Fonctions', 'route' => 'admin_fonctions_index', 'icon' => 'fas fa-user-tie'],
            ['label' => 'Templates tâches', 'route' => 'admin_task_templates_index', 'icon' => 'fas fa-layer-group'],
            ['label' => 'Types d\'entrée', 'route' => 'admin_entry_type_index', 'icon' => 'fas fa-list'],
            ['label' => 'Motifs', 'route' => 'admin_entry_motif_index', 'icon' => 'fas fa-clipboard-list'],
            ['label' => 'Gestion Articles', 'route' => 'admin_boutique_articles', 'icon' => 'fas fa-boxes-stacked'],
            ['label' => 'Contacts Email', 'route' => 'admin_email_contact_index', 'icon' => 'fas fa-envelope'],
        ];

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
            'menuAdmin'  => $menuAdmin,
            'menuGestion' => $menuGestion,
            'connectedUsers' => $connectedUsers,
            'disconnectedUsers' => $disconnectedUsers,
        ]);
    }
}
