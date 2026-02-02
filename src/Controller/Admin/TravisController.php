<?php

namespace App\Controller\Admin;

use App\Repository\SettingRepository;
use App\Security\Permission;
use App\Service\TravisApiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/travis')]
#[IsGranted(Permission::ADMIN_SETTINGS)]
class TravisController extends AbstractController
{
    #[Route('/settings', name: 'admin_travis_settings', methods: ['GET', 'POST'])]
    public function settings(
        Request $request,
        TravisApiService $travisApi,
        SettingRepository $settingRepo,
    ): Response {
        if ($request->isMethod('POST')) {
            $travisApi->saveSetting('travis_client_id', $request->request->get('client_id', ''));
            $travisApi->saveSetting('travis_client_secret', $request->request->get('client_secret', ''));
            $travisApi->saveSetting('travis_username', $request->request->get('username', ''));
            $travisApi->saveSetting('travis_password', $request->request->get('password', ''));

            $this->addFlash('success', 'Configuration Travis enregistrée.');

            return $this->redirectToRoute('admin_travis_settings');
        }

        return $this->render('admin/travis/settings.html.twig', [
            'client_id' => $settingRepo->getValue('travis_client_id', ''),
            'client_secret' => $settingRepo->getValue('travis_client_secret', ''),
            'username' => $settingRepo->getValue('travis_username', ''),
            'password' => $settingRepo->getValue('travis_password', ''),
            'isConfigured' => $travisApi->isConfigured(),
        ]);
    }

    #[Route('/dashboard', name: 'admin_travis_dashboard', methods: ['GET'])]
    public function dashboard(TravisApiService $travisApi): Response
    {
        if (!$travisApi->isConfigured()) {
            $this->addFlash('danger', 'Veuillez configurer l\'API Travis avant d\'accéder au tableau de bord.');
            return $this->redirectToRoute('admin_travis_settings');
        }

        return $this->render('admin/travis/dashboard.html.twig');
    }

    #[Route('/api/dashboard', name: 'admin_travis_dashboard_data', methods: ['GET'])]
    public function dashboardData(TravisApiService $travisApi): JsonResponse
    {
        if (!$travisApi->isConfigured()) {
            return $this->json(['error' => 'Travis API non configurée.'], 400);
        }

        try {
            $planned = $travisApi->getPlannedBookings(10);
            $active = $travisApi->getActiveBookings(10);
            $stats = $travisApi->getDashboardStats();

            $bookings = array_merge(
                $planned['hydra:member'] ?? $planned['member'] ?? (isset($planned[0]) ? $planned : []),
                $active['hydra:member'] ?? $active['member'] ?? (isset($active[0]) ? $active : [])
            );

            return $this->json([
                'bookings' => $bookings,
                'stats' => $stats,
            ]);
        } catch (\Throwable $e) {
            return $this->json(['error' => 'Erreur API Travis: ' . $e->getMessage()], 500);
        }
    }
}
