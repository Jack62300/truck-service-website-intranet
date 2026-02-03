<?php

namespace App\Controller\Api;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Cache\CacheInterface;

#[Route('/api')]
#[IsGranted('ROLE_DEV')]
class HealthController extends AbstractController
{
    #[Route('/health', name: 'api_health', methods: ['GET'])]
    public function index(
        Connection $connection,
        CacheInterface $cache,
    ): JsonResponse {
        $status = 'healthy';
        $checks = [];
        $startTime = microtime(true);

        // 1. Database check
        try {
            $dbStart = microtime(true);
            $connection->executeQuery('SELECT 1');
            $checks['database'] = [
                'status' => 'ok',
                'latency_ms' => round((microtime(true) - $dbStart) * 1000, 2),
            ];
        } catch (\Throwable $e) {
            $status = 'unhealthy';
            $checks['database'] = [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }

        // 2. Cache/Redis check
        try {
            $cacheStart = microtime(true);
            $testKey = 'health_check_' . time();
            $cache->get($testKey, fn() => 'ok');
            $cache->delete($testKey);
            $checks['cache'] = [
                'status' => 'ok',
                'latency_ms' => round((microtime(true) - $cacheStart) * 1000, 2),
            ];
        } catch (\Throwable $e) {
            $status = 'degraded';
            $checks['cache'] = [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }

        // 3. Filesystem check (var/ writable)
        $varDir = $this->getParameter('kernel.project_dir') . '/var';
        $testFile = $varDir . '/health_check_' . uniqid();
        try {
            file_put_contents($testFile, 'test');
            unlink($testFile);
            $checks['filesystem'] = ['status' => 'ok'];
        } catch (\Throwable $e) {
            $status = 'unhealthy';
            $checks['filesystem'] = [
                'status' => 'error',
                'error' => 'var/ directory not writable',
            ];
        }

        // 4. Disk space check
        $freeSpace = @disk_free_space($varDir);
        $totalSpace = @disk_total_space($varDir);
        if ($freeSpace !== false && $totalSpace !== false) {
            $freePercent = round(($freeSpace / $totalSpace) * 100, 1);
            $checks['disk'] = [
                'status' => $freePercent < 10 ? 'warning' : 'ok',
                'free_gb' => round($freeSpace / 1024 / 1024 / 1024, 2),
                'total_gb' => round($totalSpace / 1024 / 1024 / 1024, 2),
                'free_percent' => $freePercent,
            ];
            if ($freePercent < 5) {
                $status = 'degraded';
            }
        }

        // 5. Memory usage
        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->parseMemoryLimit(ini_get('memory_limit'));
        $memoryPercent = $memoryLimit > 0 ? round(($memoryUsage / $memoryLimit) * 100, 1) : 0;
        $checks['memory'] = [
            'status' => $memoryPercent > 90 ? 'warning' : 'ok',
            'used_mb' => round($memoryUsage / 1024 / 1024, 2),
            'limit_mb' => round($memoryLimit / 1024 / 1024, 2),
            'used_percent' => $memoryPercent,
        ];

        // 6. PHP version & extensions
        $checks['php'] = [
            'status' => 'ok',
            'version' => PHP_VERSION,
            'extensions' => [
                'pdo' => extension_loaded('pdo'),
                'redis' => extension_loaded('redis'),
                'intl' => extension_loaded('intl'),
                'gd' => extension_loaded('gd'),
                'zip' => extension_loaded('zip'),
            ],
        ];

        // 7. Symfony environment
        $checks['symfony'] = [
            'status' => 'ok',
            'env' => $this->getParameter('kernel.environment'),
            'debug' => $this->getParameter('kernel.debug'),
        ];

        $totalLatency = round((microtime(true) - $startTime) * 1000, 2);

        return $this->json([
            'status' => $status,
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'latency_ms' => $totalLatency,
            'checks' => $checks,
        ], $status === 'healthy' ? 200 : ($status === 'degraded' ? 200 : 503));
    }

    private function parseMemoryLimit(string $limit): int
    {
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (int) substr($limit, 0, -1);

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => (int) $limit,
        };
    }
}
