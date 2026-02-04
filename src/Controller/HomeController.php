<?php

namespace App\Controller;

use App\Repository\KeyRepository;
use App\Repository\PanicAlertRepository;
use App\Repository\ParkingRateRepository;
use App\Repository\PassageConsigneRepository;
use App\Repository\QuickAccessButtonRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\ScheduledRoundRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        QuickAccessButtonRepository $quickAccessRepository,
        ParkingRateRepository $parkingRateRepository,
        PassageConsigneRepository $consigneRepository
    ): Response {
        $quickAccessButtons = $quickAccessRepository->findAllActive();
        $parkingRates = $parkingRateRepository->findAllActive();

        // Récupérer les consignes non lues pour l'utilisateur connecté
        $unreadConsignes = [];
        if ($this->getUser()) {
            $unreadConsignes = $consigneRepository->findUnreadByUser($this->getUser());
        }

        return $this->render('home/index.html.twig', [
            'quickAccessButtons' => $quickAccessButtons,
            'parkingRates' => $parkingRates,
            'unreadConsignes' => $unreadConsignes,
        ]);
    }

    #[Route('/rondier', name: 'app_rondier_dashboard')]
    #[IsGranted(Permission::PATROL_VIEW)]
    public function rondierDashboard(
        UserRepository $userRepository,
        RoundExecutionRepository $roundExecutionRepository,
        ScheduledRoundRepository $scheduledRoundRepository,
        KeyRepository $keyRepository,
        PanicAlertRepository $panicAlertRepository
    ): Response {
        // Récupérer les utilisateurs connectés (actifs dans les 15 dernières minutes)
        $connectedUsers = $userRepository->findConnectedUsers();

        // Statistiques
        $stats = [
            'roundsToday' => $roundExecutionRepository->countCompletedToday(),
            'pendingRounds' => $scheduledRoundRepository->countPendingForToday(),
            'keysBorrowed' => $keyRepository->countCurrentlyBorrowed(),
            'activePanicAlerts' => $panicAlertRepository->countActive(),
        ];

        return $this->render('home/security_dashboard.html.twig', [
            'stats' => $stats,
            'connectedUsers' => $connectedUsers,
        ]);
    }

    #[Route('/consignes', name: 'app_consignes')]
    public function consignes(PassageConsigneRepository $repo): Response
    {
        return $this->render('home/consignes.html.twig', [
            'consignes' => $repo->findLatest(),
        ]);
    }

    #[Route('/plan', name: 'parking_dashboard_old')]
    public function dashboard(): Response
    {
        // Redirection vers le nouveau plan parking
        return $this->redirectToRoute('parking_plan');
    }
}
