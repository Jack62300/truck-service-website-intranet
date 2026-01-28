<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class DatabaseStatsService
{
    public function __construct(
        private Connection $connection,
        private CacheInterface $cache,
    ) {}

    public function getStats(): array
    {
        return $this->cache->get('dev_database_stats', function (ItemInterface $item): array {
            $item->expiresAfter(30);

            try {
                return $this->fetchStats();
            } catch (\Throwable $e) {
                return [
                    'error' => $e->getMessage(),
                    'tableCount' => 0,
                    'totalRows' => 0,
                    'tables' => [],
                    'dbSize' => null,
                ];
            }
        });
    }

    private function fetchStats(): array
    {
        $tables = [];
        $totalRows = 0;

        // Get all tables with row counts (PostgreSQL)
        $rows = $this->connection->fetchAllAssociative(
            "SELECT
                schemaname,
                relname AS table_name,
                n_live_tup AS row_count
            FROM pg_stat_user_tables
            ORDER BY n_live_tup DESC"
        );

        foreach ($rows as $row) {
            $count = (int) $row['row_count'];
            $tables[] = [
                'name' => $row['table_name'],
                'rows' => $count,
            ];
            $totalRows += $count;
        }

        // Get database size
        $dbName = $this->connection->getDatabase();
        $dbSize = $this->connection->fetchOne(
            "SELECT pg_database_size(current_database())"
        );

        return [
            'error' => null,
            'tableCount' => count($tables),
            'totalRows' => $totalRows,
            'tables' => $tables,
            'dbSize' => $dbSize ? (int) $dbSize : null,
            'dbSizeMb' => $dbSize ? round((int) $dbSize / 1048576, 1) : null,
            'dbName' => $dbName,
        ];
    }
}
