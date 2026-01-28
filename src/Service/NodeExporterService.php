<?php

namespace App\Service;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class NodeExporterService
{
    private const NODE_EXPORTER_URL = 'http://192.168.1.50:9100/metrics';
    private const CACHE_TTL = 15;

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
    ) {}

    public function getMetrics(): array
    {
        return $this->cache->get('node_exporter_metrics', function (ItemInterface $item): array {
            $item->expiresAfter(self::CACHE_TTL);

            try {
                $response = $this->httpClient->request('GET', self::NODE_EXPORTER_URL, [
                    'timeout' => 5,
                ]);
                $raw = $response->getContent();
            } catch (\Throwable $e) {
                return [
                    'error' => $e->getMessage(),
                    'cpu' => null,
                    'ram' => null,
                    'disk' => null,
                    'network' => null,
                    'uptime' => null,
                    'load' => null,
                ];
            }

            return $this->parseMetrics($raw);
        });
    }

    private function parseMetrics(string $raw): array
    {
        $lines = explode("\n", $raw);
        $metrics = [];

        foreach ($lines as $line) {
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (preg_match('/^([a-zA-Z_:][a-zA-Z0-9_:]*)\{?([^}]*)\}?\s+(.+)$/', $line, $m)) {
                $name = $m[1];
                $labels = $m[2];
                $value = (float) $m[3];
                $metrics[] = ['name' => $name, 'labels' => $labels, 'value' => $value];
            }
        }

        return [
            'error' => null,
            'cpu' => $this->parseCpu($metrics),
            'ram' => $this->parseRam($metrics),
            'disk' => $this->parseDisk($metrics),
            'network' => $this->parseNetwork($metrics),
            'uptime' => $this->parseUptime($metrics),
            'load' => $this->parseLoad($metrics),
        ];
    }

    private function parseCpu(array $metrics): array
    {
        $totalAll = 0;
        $idleAll = 0;

        foreach ($metrics as $m) {
            if ($m['name'] !== 'node_cpu_seconds_total') {
                continue;
            }
            $totalAll += $m['value'];
            if (str_contains($m['labels'], 'mode="idle"')) {
                $idleAll += $m['value'];
            }
        }

        $usagePercent = $totalAll > 0 ? round((1 - $idleAll / $totalAll) * 100, 1) : 0;

        return ['percent' => $usagePercent];
    }

    private function parseRam(array $metrics): array
    {
        $total = 0;
        $available = 0;

        foreach ($metrics as $m) {
            if ($m['name'] === 'node_memory_MemTotal_bytes') {
                $total = $m['value'];
            } elseif ($m['name'] === 'node_memory_MemAvailable_bytes') {
                $available = $m['value'];
            }
        }

        $used = $total - $available;
        $percent = $total > 0 ? round($used / $total * 100, 1) : 0;

        return [
            'total' => $total,
            'used' => $used,
            'available' => $available,
            'percent' => $percent,
            'totalGb' => round($total / 1073741824, 1),
            'usedGb' => round($used / 1073741824, 1),
        ];
    }

    private function parseDisk(array $metrics): array
    {
        $total = 0;
        $avail = 0;

        foreach ($metrics as $m) {
            if ($m['name'] === 'node_filesystem_size_bytes' && str_contains($m['labels'], 'mountpoint="/"')) {
                $total = $m['value'];
            } elseif ($m['name'] === 'node_filesystem_avail_bytes' && str_contains($m['labels'], 'mountpoint="/"')) {
                $avail = $m['value'];
            }
        }

        $used = $total - $avail;
        $percent = $total > 0 ? round($used / $total * 100, 1) : 0;

        return [
            'total' => $total,
            'used' => $used,
            'avail' => $avail,
            'percent' => $percent,
            'totalGb' => round($total / 1073741824, 1),
            'usedGb' => round($used / 1073741824, 1),
        ];
    }

    private function parseNetwork(array $metrics): array
    {
        $rx = 0;
        $tx = 0;

        foreach ($metrics as $m) {
            if ($m['name'] === 'node_network_receive_bytes_total' && !str_contains($m['labels'], 'device="lo"')) {
                $rx += $m['value'];
            } elseif ($m['name'] === 'node_network_transmit_bytes_total' && !str_contains($m['labels'], 'device="lo"')) {
                $tx += $m['value'];
            }
        }

        return [
            'rxBytes' => $rx,
            'txBytes' => $tx,
            'rxMb' => round($rx / 1048576, 1),
            'txMb' => round($tx / 1048576, 1),
        ];
    }

    private function parseUptime(array $metrics): array
    {
        $bootTime = 0;

        foreach ($metrics as $m) {
            if ($m['name'] === 'node_boot_time_seconds') {
                $bootTime = $m['value'];
                break;
            }
        }

        $uptimeSeconds = time() - (int) $bootTime;
        $days = intdiv($uptimeSeconds, 86400);
        $hours = intdiv($uptimeSeconds % 86400, 3600);
        $minutes = intdiv($uptimeSeconds % 3600, 60);

        return [
            'seconds' => $uptimeSeconds,
            'days' => $days,
            'hours' => $hours,
            'minutes' => $minutes,
            'formatted' => "{$days}j {$hours}h {$minutes}m",
        ];
    }

    private function parseLoad(array $metrics): array
    {
        $load1 = $load5 = $load15 = 0;

        foreach ($metrics as $m) {
            match ($m['name']) {
                'node_load1' => $load1 = round($m['value'], 2),
                'node_load5' => $load5 = round($m['value'], 2),
                'node_load15' => $load15 = round($m['value'], 2),
                default => null,
            };
        }

        return ['load1' => $load1, 'load5' => $load5, 'load15' => $load15];
    }
}
