<?php

namespace App\Controller\Admin;

use App\Security\Permission;
use App\Service\NodeExporterService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/dev')]
#[IsGranted(Permission::ADMIN_DASHBOARD)]
class DevDashboardController extends AbstractController
{
    #[Route('', name: 'admin_dev_dashboard', methods: ['GET'])]
    public function index(NodeExporterService $nodeExporter): Response
    {
        return $this->render('admin/dev/dashboard.html.twig', [
            'metrics' => $nodeExporter->getMetrics(),
        ]);
    }

    #[Route('/api/stats', name: 'admin_dev_api_stats', methods: ['GET'])]
    public function api(NodeExporterService $nodeExporter): JsonResponse
    {
        return $this->json($nodeExporter->getMetrics());
    }
}
