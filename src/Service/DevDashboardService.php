<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class DevDashboardService
{
    public function __construct(
        private Connection $connection,
        private CacheInterface $cache,
        private KernelInterface $kernel,
    ) {}

    public function getAllStats(): array
    {
        $safe = function (callable $fn, array $fallback): array {
            try {
                return $fn();
            } catch (\Throwable $e) {
                return array_merge($fallback, ['error' => $e->getMessage()]);
            }
        };

        return [
            'database' => $safe($this->getDatabaseStats(...), ['tableCount' => 0, 'totalRows' => 0, 'tables' => [], 'dbSizeMb' => null, 'dbName' => null, 'pgVersion' => null, 'activeConnections' => 0, 'totalConnections' => 0, 'maxConnections' => 0]),
            'php' => $safe($this->getPhpInfo(...), ['version' => PHP_VERSION, 'extensionCount' => 0, 'opcache' => null]),
            'application' => $safe($this->getAppStats(...), ['symfonyVersion' => '?', 'environment' => 'prod', 'debug' => false, 'entityCount' => 0, 'controllerCount' => 0, 'serviceCount' => 0, 'commandCount' => 0, 'templateCount' => 0]),
            'messenger' => $safe($this->getMessengerStats(...), ['pending' => 0, 'delayed' => 0, 'processing' => 0, 'failed' => 0]),
            'logs' => $safe($this->getRecentLogs(...), ['entries' => [], 'fileSizeMb' => 0]),
            'disk' => $safe($this->getDiskUsage(...), []),
            'git' => $safe($this->getGitInfo(...), ['commitHash' => 'N/A', 'commitFull' => '', 'commitMessage' => 'N/A', 'commitDate' => '', 'branch' => 'N/A', 'totalCommits' => 0, 'lastTags' => []]),
            'users' => $safe($this->getUserStats(...), ['total' => 0, 'active' => 0, 'inactive' => 0, 'onlineNow' => 0, 'last24h' => 0, 'neverLoggedIn' => 0, 'recentLogins' => []]),
        ];
    }

    public function getDatabaseStats(): array
    {
        return $this->cache->get('dev_database_stats', function (ItemInterface $item): array {
            $item->expiresAfter(30);

            $dbName = $this->connection->getDatabase();
            $tables = [];
            $totalRows = 0;

            $tableNames = $this->connection->fetchFirstColumn(
                "SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME",
                [$dbName]
            );

            foreach ($tableNames as $tableName) {
                try {
                    $count = (int) $this->connection->fetchOne(
                        'SELECT COUNT(*) FROM `' . $tableName . '`'
                    );
                } catch (\Throwable) {
                    $count = -1;
                }
                $tables[] = ['name' => $tableName, 'rows' => $count];
                if ($count > 0) $totalRows += $count;
            }

            usort($tables, fn($a, $b) => $b['rows'] <=> $a['rows']);

            $dbSize = $this->connection->fetchOne(
                "SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE TABLE_SCHEMA = ?",
                [$dbName]
            );
            $dbVersion = $this->connection->fetchOne("SELECT VERSION()");

            $activeConns = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM information_schema.processlist WHERE COMMAND != 'Sleep'"
            );
            $totalConns = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM information_schema.processlist"
            );
            $maxConns = (int) $this->connection->fetchOne("SELECT @@max_connections");

            return [
                'error' => null,
                'tableCount' => count($tables),
                'totalRows' => $totalRows,
                'tables' => $tables,
                'dbSize' => $dbSize ? (int) $dbSize : null,
                'dbSizeMb' => $dbSize ? round((int) $dbSize / 1048576, 1) : null,
                'dbName' => $dbName,
                'pgVersion' => $dbVersion,
                'activeConnections' => $activeConns,
                'totalConnections' => $totalConns,
                'maxConnections' => $maxConns,
            ];
        });
    }

    public function getPhpInfo(): array
    {
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : null;

        return [
            'error' => null,
            'version' => PHP_VERSION,
            'sapi' => php_sapi_name(),
            'memoryLimit' => ini_get('memory_limit'),
            'maxExecutionTime' => ini_get('max_execution_time'),
            'uploadMaxFilesize' => ini_get('upload_max_filesize'),
            'postMaxSize' => ini_get('post_max_size'),
            'extensions' => get_loaded_extensions(),
            'extensionCount' => count(get_loaded_extensions()),
            'opcache' => $opcache ? [
                'enabled' => $opcache['opcache_enabled'] ?? false,
                'memoryUsedMb' => isset($opcache['memory_usage']['used_memory']) ? round($opcache['memory_usage']['used_memory'] / 1048576, 1) : 0,
                'memoryFreeMb' => isset($opcache['memory_usage']['free_memory']) ? round($opcache['memory_usage']['free_memory'] / 1048576, 1) : 0,
                'hitRate' => isset($opcache['opcache_statistics']['opcache_hit_rate']) ? round($opcache['opcache_statistics']['opcache_hit_rate'], 1) : 0,
                'cachedScripts' => $opcache['opcache_statistics']['num_cached_scripts'] ?? 0,
            ] : null,
        ];
    }

    public function getAppStats(): array
    {
        return $this->cache->get('dev_app_stats', function (ItemInterface $item): array {
            $item->expiresAfter(60);

            $projectDir = $this->kernel->getProjectDir();
            $symfonyVersion = \Symfony\Component\HttpKernel\Kernel::VERSION;

            $entityCount = count(glob($projectDir . '/src/Entity/*.php') ?: []);
            $controllerCount = count(glob($projectDir . '/src/Controller/**/*.php') ?: []) + count(glob($projectDir . '/src/Controller/*.php') ?: []);
            $serviceCount = count(glob($projectDir . '/src/Service/*.php') ?: []);
            $commandCount = count(glob($projectDir . '/src/Command/*.php') ?: []);
            $templateCount = $this->countFiles($projectDir . '/templates', '*.twig');

            return [
                'error' => null,
                'symfonyVersion' => $symfonyVersion,
                'environment' => $this->kernel->getEnvironment(),
                'debug' => $this->kernel->isDebug(),
                'entityCount' => $entityCount,
                'controllerCount' => $controllerCount,
                'serviceCount' => $serviceCount,
                'commandCount' => $commandCount,
                'templateCount' => $templateCount,
            ];
        });
    }

    public function getMessengerStats(): array
    {
        return $this->cache->get('dev_messenger_stats', function (ItemInterface $item): array {
            $item->expiresAfter(10);

            // Check if messenger_messages table exists
            $dbName = $this->connection->getDatabase();
            $tableExists = (bool) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM information_schema.tables WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'messenger_messages'",
                [$dbName]
            );

            if (!$tableExists) {
                return ['error' => null, 'pending' => 0, 'delayed' => 0, 'processing' => 0, 'failed' => 0];
            }

            $pending = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM messenger_messages WHERE delivered_at IS NULL AND available_at <= NOW()"
            );
            $delayed = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM messenger_messages WHERE delivered_at IS NULL AND available_at > NOW()"
            );
            $processing = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM messenger_messages WHERE delivered_at IS NOT NULL"
            );
            $failed = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM messenger_messages WHERE queue_name = 'failed'"
            );

            return [
                'error' => null,
                'pending' => $pending,
                'delayed' => $delayed,
                'processing' => $processing,
                'failed' => $failed,
            ];
        });
    }

    public function getRecentLogs(): array
    {
        $projectDir = $this->kernel->getProjectDir();
        $env = $this->kernel->getEnvironment();
        $logDir = $projectDir . '/var/log';

        // Try Symfony log file (exact name)
        $logFile = $logDir . '/' . $env . '.log';
        if (file_exists($logFile) && filesize($logFile) > 0) {
            return $this->readLogFile($logFile);
        }

        // Try rotating log files (monolog rotating_file handler: prod-YYYY-MM-DD.log)
        $rotatingFiles = @glob($logDir . '/' . $env . '-*.log');
        if ($rotatingFiles) {
            rsort($rotatingFiles); // most recent first
            foreach ($rotatingFiles as $rf) {
                if (filesize($rf) > 0) {
                    return $this->readLogFile($rf);
                }
            }
        }

        // Try any .log file in var/log
        $anyLogs = @glob($logDir . '/*.log');
        if ($anyLogs) {
            rsort($anyLogs);
            foreach ($anyLogs as $lf) {
                if (filesize($lf) > 0) {
                    return $this->readLogFile($lf);
                }
            }
        }

        // In prod: read from journalctl (systemd) - try multiple unit patterns
        foreach (['php*-fpm', 'php-fpm', 'nginx'] as $unit) {
            $output = @shell_exec("journalctl -u {$unit} -n 30 --no-pager -o short-iso 2>/dev/null");
            if ($output && trim($output) !== '' && !str_contains($output, 'No entries')) {
                return $this->parseLogLines(explode("\n", trim($output)));
            }
        }

        // Try common log file paths
        foreach (['/var/log/nginx/error.log', '/var/log/syslog', '/var/log/php-fpm/error.log', '/var/log/php8.3-fpm.log'] as $path) {
            if (file_exists($path) && is_readable($path) && filesize($path) > 0) {
                return $this->readLogFile($path);
            }
        }

        return ['error' => null, 'entries' => [], 'fileSizeMb' => 0, 'source' => 'none'];
    }

    private function readLogFile(string $logFile): array
    {
        $fileSize = filesize($logFile);
        $entries = [];

        $fp = fopen($logFile, 'r');
        if ($fp) {
            $readBytes = min($fileSize, 8192);
            if ($readBytes > 0) {
                fseek($fp, -$readBytes, SEEK_END);
                $content = fread($fp, $readBytes);
            } else {
                $content = '';
            }
            fclose($fp);

            return $this->parseLogLines(explode("\n", $content), $fileSize);
        }

        return ['error' => null, 'entries' => [], 'fileSizeMb' => round($fileSize / 1048576, 2), 'source' => 'file'];
    }

    private function parseLogLines(array $lines, int $fileSize = 0): array
    {
        $lines = array_filter($lines, fn($l) => trim($l) !== '');
        $lines = array_slice($lines, -25);

        $entries = [];
        foreach ($lines as $line) {
            $level = 'INFO';
            if (preg_match('/\b(DEBUG|INFO|NOTICE|WARNING|ERROR|CRITICAL|ALERT|EMERGENCY|error|warn|crit)\b/i', $line, $m)) {
                $level = strtoupper($m[1]);
                if ($level === 'WARN') $level = 'WARNING';
                if ($level === 'CRIT') $level = 'CRITICAL';
            }
            $entries[] = [
                'line' => mb_substr(trim($line), 0, 250),
                'level' => $level,
            ];
        }

        return [
            'error' => null,
            'entries' => $entries,
            'fileSizeMb' => $fileSize > 0 ? round($fileSize / 1048576, 2) : 0,
            'source' => $fileSize > 0 ? 'file' : 'system',
        ];
    }

    public function getDiskUsage(): array
    {
        return $this->cache->get('dev_disk_usage', function (ItemInterface $item): array {
            $item->expiresAfter(120);

            $projectDir = $this->kernel->getProjectDir();

            $folders = [
                'uploads' => $projectDir . '/public/uploads',
                'logs' => $projectDir . '/var/log',
                'cache' => $projectDir . '/var/cache',
                'vendor' => $projectDir . '/vendor',
                'public' => $projectDir . '/public',
            ];

            $result = [];
            foreach ($folders as $name => $path) {
                if (is_dir($path)) {
                    // Use du for speed instead of PHP recursion
                    $sizeKb = @shell_exec("du -sk " . escapeshellarg($path) . " 2>/dev/null | cut -f1");
                    $sizeKb = $sizeKb ? (int) trim($sizeKb) : 0;
                    $result[$name] = [
                        'path' => $path,
                        'sizeMb' => round($sizeKb / 1024, 1),
                    ];
                } else {
                    $result[$name] = ['path' => $path, 'sizeMb' => 0];
                }
            }

            return $result;
        });
    }

    public function getGitInfo(): array
    {
        return $this->cache->get('dev_git_info', function (ItemInterface $item): array {
            $item->expiresAfter(120);

            $projectDir = $this->kernel->getProjectDir();
            $dir = escapeshellarg($projectDir);

            $commitHash = trim(@shell_exec("cd {$dir} && git rev-parse --short HEAD 2>/dev/null") ?: 'N/A');
            $commitFull = trim(@shell_exec("cd {$dir} && git rev-parse HEAD 2>/dev/null") ?: '');
            $commitMessage = trim(@shell_exec("cd {$dir} && git log -1 --pretty=%s 2>/dev/null") ?: 'N/A');
            $commitDate = trim(@shell_exec("cd {$dir} && git log -1 --pretty=%ci 2>/dev/null") ?: '');
            $branch = trim(@shell_exec("cd {$dir} && git rev-parse --abbrev-ref HEAD 2>/dev/null") ?: 'N/A');
            $totalCommits = trim(@shell_exec("cd {$dir} && git rev-list --count HEAD 2>/dev/null") ?: '0');
            $lastTags = trim(@shell_exec("cd {$dir} && git tag --sort=-creatordate 2>/dev/null | head -3") ?: '');

            return [
                'error' => null,
                'commitHash' => $commitHash,
                'commitFull' => $commitFull,
                'commitMessage' => $commitMessage,
                'commitDate' => $commitDate,
                'branch' => $branch,
                'totalCommits' => (int) $totalCommits,
                'lastTags' => array_filter(explode("\n", $lastTags)),
            ];
        });
    }

    public function getUserStats(): array
    {
        return $this->cache->get('dev_user_stats', function (ItemInterface $item): array {
            $item->expiresAfter(15);

            $totalUsers = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM `user`');
            $activeUsers = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM `user` WHERE is_active = 1');
            $inactiveUsers = $totalUsers - $activeUsers;

            $onlineNow = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM `user` WHERE last_activity_at > NOW() - INTERVAL 5 MINUTE"
            );

            $last24h = (int) $this->connection->fetchOne(
                "SELECT COUNT(*) FROM `user` WHERE last_activity_at > NOW() - INTERVAL 24 HOUR"
            );

            $neverLoggedIn = (int) $this->connection->fetchOne(
                'SELECT COUNT(*) FROM `user` WHERE last_login_at IS NULL AND is_active = 1'
            );

            $recentLogins = $this->connection->fetchAllAssociative(
                'SELECT prenom, nom, last_login_at FROM `user`
                 WHERE last_login_at IS NOT NULL
                 ORDER BY last_login_at DESC LIMIT 10'
            );

            $formattedLogins = [];
            foreach ($recentLogins as $u) {
                $dt = $u['last_login_at'];
                if ($dt instanceof \DateTimeInterface) {
                    $dt = $dt->format('d/m/Y H:i');
                } elseif (is_string($dt)) {
                    try {
                        $dt = (new \DateTimeImmutable($dt))->format('d/m/Y H:i');
                    } catch (\Throwable) {}
                }
                $formattedLogins[] = [
                    'name' => ($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? ''),
                    'at' => $dt,
                ];
            }

            return [
                'error' => null,
                'total' => $totalUsers,
                'active' => $activeUsers,
                'inactive' => $inactiveUsers,
                'onlineNow' => $onlineNow,
                'last24h' => $last24h,
                'neverLoggedIn' => $neverLoggedIn,
                'recentLogins' => $formattedLogins,
            ];
        });
    }

    private function countFiles(string $dir, string $pattern): int
    {
        if (!is_dir($dir)) {
            return 0;
        }

        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && fnmatch($pattern, $file->getFilename())) {
                $count++;
            }
        }

        return $count;
    }
}
