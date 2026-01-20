<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\KeyRepository;
use App\Repository\PanicAlertRepository;
use App\Repository\PassageConsigneRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\ScheduledRoundRepository;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class HomeController extends AbstractController
{
    public function __construct(
        private RequestStack $requestStack
    ) {
    }

    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        // Stocker le secteur exploitation en session (toujours, même avant la redirection)
        if ($user) {
            $this->requestStack->getSession()->set('current_sector', User::SECTOR_EXPLOITATION);
        }

        // Seuls les utilisateurs avec UNIQUEMENT le secteur sécurité (rondiers sans accès exploitation) sont redirigés
        // Les admins et utilisateurs avec accès exploitation restent sur app_home
        if ($user) {
            $allowedSectors = $user->getAllowedSectors();

            // Si l'utilisateur n'a QUE le secteur sécurité (pas exploitation, pas administration)
            $hasOnlySecurite = in_array(User::SECTOR_SECURITE, $allowedSectors)
                && !in_array(User::SECTOR_EXPLOITATION, $allowedSectors)
                && !in_array(User::SECTOR_ADMINISTRATION, $allowedSectors);

            if ($hasOnlySecurite) {
                $this->requestStack->getSession()->set('current_sector', User::SECTOR_SECURITE);
                return $this->redirectToRoute('app_home_security');
            }
        }

        return $this->render('home/index.html.twig');
    }

    #[Route('/security', name: 'app_home_security')]
    public function securityDashboard(
        UserRepository $userRepository,
        RoundExecutionRepository $roundExecutionRepository,
        ScheduledRoundRepository $scheduledRoundRepository,
        KeyRepository $keyRepository,
        PanicAlertRepository $panicAlertRepository
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // Vérifier que l'utilisateur a accès au secteur sécurité
        if (!$user->canAccessSector(User::SECTOR_SECURITE)) {
            $this->addFlash('error', 'Vous n\'avez pas accès au secteur Sécurité.');
            return $this->redirectToRoute('app_home');
        }

        // Stocker le secteur actuel en session
        $this->requestStack->getSession()->set('current_sector', User::SECTOR_SECURITE);

        // Récupérer les utilisateurs connectés (actifs dans les 15 dernières minutes)
        $connectedUsers = $userRepository->findConnectedUsers();

        // Statistiques
        $today = new \DateTimeImmutable('today');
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
        $sector = $this->requestStack->getSession()->get('current_sector', 'exploitation');

        return $this->render('home/consignes.html.twig', [
            'consignes' => $repo->findLatestBySector($sector),
            'currentSector' => $sector,
        ]);
    }

    #[Route('/plan', name: 'parking_dashboard')]
    public function dashboard(): Response
    {
        return $this->render('plan/index.html.twig');
    }

    #[Route('/switch-sector/{sector}', name: 'app_switch_sector')]
    public function switchSector(string $sector): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user->canAccessSector($sector)) {
            $this->addFlash('error', 'Vous n\'avez pas accès à ce secteur.');
            return $this->redirectToRoute('app_home');
        }

        $this->requestStack->getSession()->set('current_sector', $sector);

        return match ($sector) {
            User::SECTOR_SECURITE => $this->redirectToRoute('app_home_security'),
            User::SECTOR_ADMINISTRATION => $this->redirectToRoute('admin_dashboard'),
            default => $this->redirectToRoute('app_home'),
        };
    }
}
