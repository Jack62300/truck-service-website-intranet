<?php

namespace App\Service;

use App\Repository\UserRepository;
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
        private UserRepository $userRepository,
    ) {}

    public function getAllStats(): array
    {
        return [
            'database' => $this->getDatabaseStats(),
            'php' => $this->getPhpInfo(),
            'application' => $this->getAppStats(),
            'messenger' => $this->getMessengerStats(),
            'logs' => $this->getRecentLogs(),
            'disk' => $this->getDiskUsage(),
            'git' => $this->getGitInfo(),
            'users' => $this->getUserStats(),
        ];
    }

    public function getDatabaseStats(): array
    {
        return $this->cache->get('dev_database_stats', function (ItemInterface $item): array {
            $item->expiresAfter(30);

            try {
                $tables = [];
                $totalRows = 0;

                // Get all user table names
                $tableNames = $this->connection->fetchFirstColumn(
                    "SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename"
                );

                foreach ($tableNames as $tableName) {
                    $count = (int) $this->connection->fetchOne(
                        'SELECT COUNT(*) FROM "' . $tableName . '"'
                    );
                    $tables[] = ['name' => $tableName, 'rows' => $count];
                    $totalRows += $count;
                }

                // Sort by row count descending
                usort($tables, fn($a, $b) => $b['rows'] <=> $a['rows']);

                $dbSize = $this->connection->fetchOne("SELECT pg_database_size(current_database())");
                $dbName = $this->connection->getDatabase();

                // PostgreSQL version
                $pgVersion = $this->connection->fetchOne("SHOW server_version");

                // Active connections
                $activeConns = (int) $this->connection->fetchOne(
                    "SELECT count(*) FROM pg_stat_activity WHERE state = 'active'"
                );
                $totalConns = (int) $this->connection->fetchOne(
                    "SELECT count(*) FROM pg_stat_activity"
                );
                $maxConns = (int) $this->connection->fetchOne("SHOW max_connections");

                return [
                    'error' => null,
                    'tableCount' => count($tables),
                    'totalRows' => $totalRows,
                    'tables' => $tables,
                    'dbSize' => $dbSize ? (int) $dbSize : null,
                    'dbSizeMb' => $dbSize ? round((int) $dbSize / 1048576, 1) : null,
                    'dbName' => $dbName,
                    'pgVersion' => $pgVersion,
                    'activeConnections' => $activeConns,
                    'totalConnections' => $totalConns,
                    'maxConnections' => $maxConns,
                ];
            } catch (\Throwable $e) {
                return ['error' => $e->getMessage(), 'tableCount' => 0, 'totalRows' => 0, 'tables' => [], 'dbSizeMb' => null, 'dbName' => null, 'pgVersion' => null, 'activeConnections' => 0, 'totalConnections' => 0, 'maxConnections' => 0];
            }
        });
    }

    public function getPhpInfo(): array
    {
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : null;

        return [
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
            $item->expiresAfter(30);

            $projectDir = $this->kernel->getProjectDir();

            // Symfony version
            $symfonyVersion = \Symfony\Component\HttpKernel\Kernel::VERSION;

            // Environment
            $env = $this->kernel->getEnvironment();
            $debug = $this->kernel->isDebug();

            // Count entities, controllers, services
            $entityCount = count(glob($projectDir . '/src/Entity/*.php') ?: []);
            $controllerCount = count(glob($projectDir . '/src/Controller/**/*.php') ?: []) + count(glob($projectDir . '/src/Controller/*.php') ?: []);
            $serviceCount = count(glob($projectDir . '/src/Service/*.php') ?: []);
            $commandCount = count(glob($projectDir . '/src/Command/*.php') ?: []);
            $templateCount = $this->countFiles($projectDir . '/templates', '*.twig');

            return [
                'symfonyVersion' => $symfonyVersion,
                'environment' => $env,
                'debug' => $debug,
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

            try {
                $pending = (int) $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM messenger_messages WHERE delivered_at IS NULL AND available_at <= NOW()"
                );
                $delayed = (int) $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM messenger_messages WHERE delivered_at IS NULL AND available_at > NOW()"
                );
                $processing = (int) $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM messenger_messages WHERE delivered_at IS NOT NULL"
                );

                // Failed messages
                $failed = 0;
                try {
                    $failed = (int) $this->connection->fetchOne(
                        "SELECT COUNT(*) FROM messenger_messages WHERE queue_name = 'failed'"
                    );
                } catch (\Throwable) {}

                return [
                    'error' => null,
                    'pending' => $pending,
                    'delayed' => $delayed,
                    'processing' => $processing,
                    'failed' => $failed,
                ];
            } catch (\Throwable $e) {
                return ['error' => $e->getMessage(), 'pending' => 0, 'delayed' => 0, 'processing' => 0, 'failed' => 0];
            }
        });
    }

    public function getRecentLogs(): array
    {
        $projectDir = $this->kernel->getProjectDir();
        $env = $this->kernel->getEnvironment();
        $logFile = $projectDir . '/var/log/' . $env . '.log';

        if (!file_exists($logFile)) {
            return ['error' => 'Fichier log introuvable', 'entries' => [], 'fileSize' => 0];
        }

        $fileSize = filesize($logFile);
        $entries = [];

        // Read last 2KB of the file
        $fp = fopen($logFile, 'r');
        if ($fp) {
            $readBytes = min($fileSize, 4096);
            fseek($fp, -$readBytes, SEEK_END);
            $content = fread($fp, $readBytes);
            fclose($fp);

            $lines = array_filter(explode("\n", $content));
            $lines = array_slice($lines, -20);

            foreach ($lines as $line) {
                $level = 'INFO';
                if (preg_match('/\.(DEBUG|INFO|NOTICE|WARNING|ERROR|CRITICAL|ALERT|EMERGENCY)\b/', $line, $m)) {
                    $level = $m[1];
                }
                $entries[] = [
                    'line' => mb_substr(trim($line), 0, 200),
                    'level' => $level,
                ];
            }
        }

        return [
            'error' => null,
            'entries' => $entries,
            'fileSizeMb' => round($fileSize / 1048576, 2),
        ];
    }

    public function getDiskUsage(): array
    {
        return $this->cache->get('dev_disk_usage', function (ItemInterface $item): array {
            $item->expiresAfter(60);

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
                    $size = $this->getDirectorySize($path);
                    $result[$name] = [
                        'path' => $path,
                        'sizeMb' => round($size / 1048576, 1),
                        'sizeGb' => round($size / 1073741824, 2),
                    ];
                } else {
                    $result[$name] = ['path' => $path, 'sizeMb' => 0, 'sizeGb' => 0];
                }
            }

            return $result;
        });
    }

    public function getGitInfo(): array
    {
        return $this->cache->get('dev_git_info', function (ItemInterface $item): array {
            $item->expiresAfter(60);

            $projectDir = $this->kernel->getProjectDir();

            $commitHash = trim(shell_exec("cd {$projectDir} && git rev-parse --short HEAD 2>/dev/null") ?: 'N/A');
            $commitFull = trim(shell_exec("cd {$projectDir} && git rev-parse HEAD 2>/dev/null") ?: '');
            $commitMessage = trim(shell_exec("cd {$projectDir} && git log -1 --pretty=%s 2>/dev/null") ?: 'N/A');
            $commitDate = trim(shell_exec("cd {$projectDir} && git log -1 --pretty=%ci 2>/dev/null") ?: '');
            $branch = trim(shell_exec("cd {$projectDir} && git rev-parse --abbrev-ref HEAD 2>/dev/null") ?: 'N/A');
            $totalCommits = trim(shell_exec("cd {$projectDir} && git rev-list --count HEAD 2>/dev/null") ?: '0');
            $lastTags = trim(shell_exec("cd {$projectDir} && git tag --sort=-creatordate | head -3 2>/dev/null") ?: '');

            return [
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

            try {
                $totalUsers = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM \"user\"");
                $activeUsers = (int) $this->connection->fetchOne("SELECT COUNT(*) FROM \"user\" WHERE is_active = true");
                $inactiveUsers = $totalUsers - $activeUsers;

                // Users active in last 5 minutes
                $onlineNow = (int) $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM \"user\" WHERE last_activity_at > NOW() - INTERVAL '5 minutes'"
                );

                // Users active in last 24h
                $last24h = (int) $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM \"user\" WHERE last_activity_at > NOW() - INTERVAL '24 hours'"
                );

                // Users never logged in
                $neverLoggedIn = (int) $this->connection->fetchOne(
                    "SELECT COUNT(*) FROM \"user\" WHERE last_login_at IS NULL AND is_active = true"
                );

                // Recent logins (last 10)
                $recentLogins = $this->connection->fetchAllAssociative(
                    "SELECT prenom, nom, last_login_at FROM \"user\"
                     WHERE last_login_at IS NOT NULL
                     ORDER BY last_login_at DESC LIMIT 10"
                );

                $formattedLogins = [];
                foreach ($recentLogins as $u) {
                    $formattedLogins[] = [
                        'name' => $u['prenom'] . ' ' . $u['nom'],
                        'at' => $u['last_login_at'],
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
            } catch (\Throwable $e) {
                return ['error' => $e->getMessage(), 'total' => 0, 'active' => 0, 'inactive' => 0, 'onlineNow' => 0, 'last24h' => 0, 'neverLoggedIn' => 0, 'recentLogins' => []];
            }
        });
    }

    private function getDirectorySize(string $path): int
    {
        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $size;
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
