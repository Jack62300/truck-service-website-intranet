<?php

namespace App\Controller\Admin;

use App\Service\DevDashboardService;
use App\Service\NodeExporterService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/dev')]
#[IsGranted('ROLE_DEV')]
class DevDashboardController extends AbstractController
{
    #[Route('', name: 'admin_dev_dashboard', methods: ['GET'])]
    public function index(NodeExporterService $nodeExporter, DevDashboardService $devService): Response
    {
        return $this->render('admin/dev/dashboard.html.twig', [
            'metrics' => $nodeExporter->getMetrics(),
            'stats' => $devService->getAllStats(),
        ]);
    }

    #[Route('/api/stats', name: 'admin_dev_api_stats', methods: ['GET'])]
    public function api(NodeExporterService $nodeExporter, DevDashboardService $devService): JsonResponse
    {
        return $this->json([
            'server' => $nodeExporter->getMetrics(),
            'stats' => $devService->getAllStats(),
        ]);
    }
}
