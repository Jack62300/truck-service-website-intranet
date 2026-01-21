<?php

namespace App\Service;

use App\Repository\UserRepository;
use App\Repository\TasksRepository;
use App\Repository\KeyLoanRepository;
use App\Repository\MainLogRepository;
use App\Repository\EntryLogRepository;
use App\Repository\PanicAlertRepository;
use App\Repository\PhoneNumberRepository;
use App\Repository\IncidentReportRepository;
use App\Repository\ParkingCounterRepository;
use App\Repository\ControleVehiculeRepository;
use App\Repository\ConsumableRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\NicolinCountRepository;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class DashboardStatsService
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly IncidentReportRepository $incidentReportRepo,
        private readonly KeyLoanRepository $keyLoanRepo,
        private readonly EntryLogRepository $entryLogRepo,
        private readonly MainLogRepository $mainLogRepo,
        private readonly PhoneNumberRepository $phoneRepo,
        private readonly UserRepository $userRepo,
        private readonly TasksRepository $tasksRepo,
        private readonly ControleVehiculeRepository $controleRepo,
        private readonly PanicAlertRepository $panicRepo,
        private readonly ParkingCounterRepository $parkingCounterRepo,
        private readonly ConsumableRepository $consumableRepo,
        private readonly RoundExecutionRepository $roundExecutionRepo,
        private readonly NicolinCountRepository $nicolinCountRepo,
        private readonly ParkingStorageService $parkingStorageService,
    ) {
    }

    /**
     * Get all dashboard statistics with caching
     */
    public function getStats(): array
    {
        $today = new \DateTime('today');
        $fiveMinutesAgo = new \DateTimeImmutable('-5 minutes');

        // Short-lived stats (30 seconds cache) - these change frequently
        $liveStats = $this->cache->get('dashboard_live_stats', function (ItemInterface $item) use ($today, $fiveMinutesAgo) {
            $item->expiresAfter(30);

            return [
                'entries' => (int) $this->entryLogRepo->createQueryBuilder('e')
                    ->select('COUNT(e.id)')
                    ->where('e.dateEntree >= :today')
                    ->setParameter('today', $today)
                    ->getQuery()
                    ->getSingleScalarResult(),

                'exits' => (int) $this->entryLogRepo->createQueryBuilder('e')
                    ->select('COUNT(e.id)')
                    ->where('e.dateSortie >= :today')
                    ->andWhere('e.dateSortie IS NOT NULL')
                    ->setParameter('today', $today)
                    ->getQuery()
                    ->getSingleScalarResult(),

                'keysBorrowed' => $this->keyLoanRepo->count(['returnedAt' => null]),
                'openLogs' => $this->mainLogRepo->count(['isClosed' => false]),
                'activeTasks' => $this->tasksRepo->count(['technicalSummary' => 'EN_COURS']),
                'activePanicAlerts' => $this->panicRepo->count(['resolvedAt' => null]),
                'roundsInProgress' => $this->roundExecutionRepo->count(['status' => 'in_progress']),
                'roundsToday' => (int) $this->roundExecutionRepo->createQueryBuilder('re')
                    ->select('COUNT(re.id)')
                    ->where('re.startedAt >= :today')
                    ->setParameter('today', $today)
                    ->getQuery()
                    ->getSingleScalarResult(),
            ];
        });

        // Medium-lived stats (5 minutes cache)
        $mediumStats = $this->cache->get('dashboard_medium_stats', function (ItemInterface $item) {
            $item->expiresAfter(300);

            $firstDayOfMonth = new \DateTime('first day of this month');

            return [
                'totalReports' => $this->incidentReportRepo->count([]),
                'phoneNumbers' => $this->phoneRepo->count([]),
                'activeUsers' => $this->userRepo->count(['isActive' => true]),
                'controleThisMonth' => (int) $this->controleRepo->createQueryBuilder('c')
                    ->select('COUNT(c.id)')
                    ->where('c.dateControle >= :firstDay')
                    ->setParameter('firstDay', $firstDayOfMonth)
                    ->getQuery()
                    ->getSingleScalarResult(),
                'lowStockConsumables' => count($this->consumableRepo->findLowStock()),
                'pendingNicolinCount' => $this->nicolinCountRepo->countPending(),
            ];
        });

        // Parking plan stats (separate cache, 60 seconds)
        $parkingStats = $this->cache->get('dashboard_parking_stats', function (ItemInterface $item) {
            $item->expiresAfter(60);

            $stats = $this->parkingStorageService->getStats();

            // Total des places disponibles
            $totalCapacity = $stats['p1']['total'] + $stats['p2']['total'] + $stats['frigo']['total'] + $stats['extra']['total'];
            $totalOccupied = $stats['total'];
            $totalAvailable = $totalCapacity - $totalOccupied;

            return [
                'parkingTotal' => $totalOccupied,
                'parkingCapacity' => $totalCapacity,
                'parkingAvailable' => $totalAvailable,
                'parkingCales' => $stats['cales'],
                'parkingRemorques' => $stats['remorques'],
                'parkingSales' => $stats['sales'],
                'parkingP1' => $stats['p1'],
                'parkingP2' => $stats['p2'],
                'parkingFrigo' => $stats['frigo'],
                'parkingExtra' => $stats['extra'],
            ];
        });

        return array_merge($liveStats, $mediumStats, $parkingStats);
    }

    /**
     * Get connected users (never cached - needs real-time data)
     */
    public function getConnectedUsers(): array
    {
        $fiveMinutesAgo = new \DateTimeImmutable('-5 minutes');

        return $this->userRepo->createQueryBuilder('u')
            ->where('u.lastActivityAt >= :fiveMinutes')
            ->andWhere('u.isActive = true')
            ->setParameter('fiveMinutes', $fiveMinutesAgo)
            ->orderBy('u.lastActivityAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get disconnected users (never cached - needs real-time data)
     */
    public function getDisconnectedUsers(): array
    {
        $fiveMinutesAgo = new \DateTimeImmutable('-5 minutes');

        return $this->userRepo->createQueryBuilder('u')
            ->where('u.isActive = true')
            ->andWhere('u.lastActivityAt IS NULL OR u.lastActivityAt < :fiveMinutes')
            ->setParameter('fiveMinutes', $fiveMinutesAgo)
            ->orderBy('u.prenom', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Invalidate all dashboard caches
     */
    public function invalidateCache(): void
    {
        $this->cache->delete('dashboard_live_stats');
        $this->cache->delete('dashboard_medium_stats');
        $this->cache->delete('dashboard_parking_stats');
    }
}
