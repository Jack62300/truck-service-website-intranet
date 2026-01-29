<?php

namespace App\Controller\Admin;

use App\Service\DevDashboardService;
use App\Service\NodeExporterService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/dev')]
#[IsGranted('ROLE_DEV')]
class DevDashboardController extends AbstractController
{
    private const ALLOWED_COMMANDS = [
        'cache:clear' => ['cmd' => 'cache:clear --no-interaction', 'label' => 'Cache Clear', 'icon' => 'bolt', 'color' => 'orange'],
        'cache:warmup' => ['cmd' => 'cache:warmup --no-interaction', 'label' => 'Cache Warmup', 'icon' => 'fire', 'color' => 'red'],
        'doctrine:migrations:status' => ['cmd' => 'doctrine:migrations:status --no-interaction', 'label' => 'Migrations Status', 'icon' => 'database', 'color' => 'blue'],
        'debug:router' => ['cmd' => 'debug:router --no-interaction', 'label' => 'Routes', 'icon' => 'route', 'color' => 'purple'],
        'messenger:stats' => ['cmd' => 'messenger:stats --no-interaction', 'label' => 'Messenger Stats', 'icon' => 'envelope', 'color' => 'cyan'],
        'doctrine:schema:validate' => ['cmd' => 'doctrine:schema:validate --no-interaction', 'label' => 'Schema Validate', 'icon' => 'check-double', 'color' => 'green'],
        'app:check-inactivity' => ['cmd' => 'app:check-inactivity --no-interaction', 'label' => 'Check Inactivité', 'icon' => 'eye', 'color' => 'yellow'],
        'app:check-key-loans' => ['cmd' => 'app:check-key-loans --no-interaction', 'label' => 'Check Clés', 'icon' => 'key', 'color' => 'teal'],
        'app:generate-task-runs_DAY' => ['cmd' => 'app:generate-task-runs DAY --no-interaction', 'label' => 'Tasks JOUR', 'icon' => 'sun', 'color' => 'yellow'],
        'app:generate-task-runs_NIGHT' => ['cmd' => 'app:generate-task-runs NIGHT --no-interaction', 'label' => 'Tasks NUIT', 'icon' => 'moon', 'color' => 'indigo'],
        'app:driver-ban:archive-expired' => ['cmd' => 'app:driver-ban:archive-expired --no-interaction', 'label' => 'Archive Bans', 'icon' => 'archive', 'color' => 'pink'],
        'debug:container' => ['cmd' => 'debug:container --no-interaction --show-arguments 2>&1 | head -50', 'label' => 'Services (50)', 'icon' => 'cubes', 'color' => 'indigo'],
    ];

    #[Route('', name: 'admin_dev_dashboard', methods: ['GET'])]
    public function index(NodeExporterService $nodeExporter, DevDashboardService $devService): Response
    {
        return $this->render('admin/dev/dashboard.html.twig', [
            'metrics' => $nodeExporter->getMetrics(),
            'stats' => $devService->getAllStats(),
            'commands' => self::ALLOWED_COMMANDS,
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

    #[Route('/api/console', name: 'admin_dev_api_console', methods: ['POST'])]
    public function runCommand(Request $request): JsonResponse
    {
        $commandKey = $request->request->get('command', '');

        if (!isset(self::ALLOWED_COMMANDS[$commandKey])) {
            return $this->json(['success' => false, 'output' => 'Commande non autorisée.'], 403);
        }

        $cmd = self::ALLOWED_COMMANDS[$commandKey]['cmd'];
        $projectDir = $this->getParameter('kernel.project_dir');
        $phpBin = PHP_SAPI === 'cli' ? PHP_BINARY : 'php';
        $fullCmd = sprintf(
            'cd %s && %s bin/console %s 2>&1',
            escapeshellarg($projectDir),
            escapeshellarg($phpBin),
            $cmd
        );

        $startTime = microtime(true);
        $output = @shell_exec($fullCmd);
        $duration = round((microtime(true) - $startTime) * 1000);

        return $this->json([
            'success' => true,
            'command' => 'php bin/console ' . $cmd,
            'output' => $output ?: '(aucune sortie)',
            'duration' => $duration,
        ]);
    }
}
