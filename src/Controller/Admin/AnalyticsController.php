<?php

namespace App\Controller\Admin;

use App\Repository\IncidentReportRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\ControleVehiculeRepository;
use App\Repository\EntryLogRepository;
use App\Repository\PanicAlertRepository;
use App\Security\Permission;
use App\Service\ExportService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/analytics')]
#[IsGranted(Permission::ADMIN_DASHBOARD)]
class AnalyticsController extends AbstractController
{
    #[Route('', name: 'admin_analytics', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/analytics/index.html.twig');
    }

    #[Route('/data', name: 'admin_analytics_data', methods: ['GET'])]
    public function getData(
        Request $request,
        Connection $connection,
        IncidentReportRepository $incidentRepo,
        RoundExecutionRepository $roundRepo,
        ControleVehiculeRepository $controleRepo,
    ): JsonResponse {
        $period = $request->query->get('period', '30');
        $days = min((int) $period, 365);

        $startDate = new \DateTimeImmutable("-{$days} days");
        $startDateStr = $startDate->format('Y-m-d 00:00:00');

        // Use native SQL for DATE() function compatibility

        // Incidents par jour et par type
        $incidentsByDay = $connection->fetchAllAssociative(
            "SELECT DATE(created_at) as date, type, COUNT(id) as count
             FROM incident_report
             WHERE created_at >= :start
             GROUP BY DATE(created_at), type
             ORDER BY date ASC",
            ['start' => $startDateStr]
        );

        // Rondes par jour et par statut
        $roundsByDay = $connection->fetchAllAssociative(
            "SELECT DATE(started_at) as date, status, COUNT(id) as count
             FROM round_execution
             WHERE started_at >= :start
             GROUP BY DATE(started_at), status
             ORDER BY date ASC",
            ['start' => $startDateStr]
        );

        // Contrôles véhicules par jour
        $controlesByDay = $connection->fetchAllAssociative(
            "SELECT DATE(date_controle) as date, COUNT(id) as count
             FROM controle_vehicule
             WHERE date_controle >= :start
             GROUP BY DATE(date_controle)
             ORDER BY date ASC",
            ['start' => $startDateStr]
        );

        // Entrées par jour
        $entriesByDay = $connection->fetchAllAssociative(
            "SELECT DATE(date_entree) as date, COUNT(id) as entries
             FROM entry_log
             WHERE date_entree >= :start
             GROUP BY DATE(date_entree)
             ORDER BY date ASC",
            ['start' => $startDateStr]
        );

        // Sorties par jour
        $exitsByDay = $connection->fetchAllAssociative(
            "SELECT DATE(date_sortie) as date, COUNT(id) as exits
             FROM entry_log
             WHERE date_sortie >= :start AND date_sortie IS NOT NULL
             GROUP BY DATE(date_sortie)
             ORDER BY date ASC",
            ['start' => $startDateStr]
        );

        // Alertes SOS par jour
        $panicByDay = $connection->fetchAllAssociative(
            "SELECT DATE(triggered_at) as date, COUNT(id) as count
             FROM panic_alert
             WHERE triggered_at >= :start
             GROUP BY DATE(triggered_at)
             ORDER BY date ASC",
            ['start' => $startDateStr]
        );

        // Statistiques agrégées (using repositories for simplicity)
        $totalIncidents = $incidentRepo->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->where('i.createdAt >= :start')
            ->setParameter('start', $startDate)
            ->getQuery()
            ->getSingleScalarResult();

        $totalRounds = $roundRepo->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.startedAt >= :start')
            ->setParameter('start', $startDate)
            ->getQuery()
            ->getSingleScalarResult();

        $completedRounds = $roundRepo->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.startedAt >= :start')
            ->andWhere('r.status = :status')
            ->setParameter('start', $startDate)
            ->setParameter('status', 'completed')
            ->getQuery()
            ->getSingleScalarResult();

        $totalControles = $controleRepo->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.dateControle >= :start')
            ->setParameter('start', $startDate)
            ->getQuery()
            ->getSingleScalarResult();

        // Incidents par type (pie chart)
        $incidentsByType = $connection->fetchAllAssociative(
            "SELECT type, COUNT(id) as count
             FROM incident_report
             WHERE created_at >= :start
             GROUP BY type",
            ['start' => $startDateStr]
        );

        // Debug: count total records in each table (all time)
        $debugCounts = [
            'incidents_all' => $connection->fetchOne("SELECT COUNT(*) FROM incident_report"),
            'rounds_all' => $connection->fetchOne("SELECT COUNT(*) FROM round_execution"),
            'controles_all' => $connection->fetchOne("SELECT COUNT(*) FROM controle_vehicule"),
            'entries_all' => $connection->fetchOne("SELECT COUNT(*) FROM entry_log"),
            'panic_all' => $connection->fetchOne("SELECT COUNT(*) FROM panic_alert"),
        ];

        return $this->json([
            'period' => $days,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => (new \DateTimeImmutable('now'))->format('Y-m-d'),
            'debug' => $debugCounts,
            'summary' => [
                'totalIncidents' => (int) $totalIncidents,
                'totalRounds' => (int) $totalRounds,
                'completedRounds' => (int) $completedRounds,
                'roundCompletionRate' => $totalRounds > 0 ? round(($completedRounds / $totalRounds) * 100, 1) : 0,
                'totalControles' => (int) $totalControles,
            ],
            'charts' => [
                'incidentsByDay' => $this->formatTimeSeriesData($incidentsByDay, 'type', $startDate, $days),
                'incidentsByType' => $this->formatPieData($incidentsByType),
                'roundsByDay' => $this->formatTimeSeriesData($roundsByDay, 'status', $startDate, $days),
                'controlesByDay' => $this->formatSimpleTimeSeries($controlesByDay, $startDate, $days),
                'entriesExitsByDay' => $this->formatEntriesExits($entriesByDay, $exitsByDay, $startDate, $days),
                'panicByDay' => $this->formatSimpleTimeSeries($panicByDay, $startDate, $days),
            ],
        ]);
    }

    private function formatTimeSeriesData(array $data, string $groupField, \DateTimeImmutable $startDate, int $days): array
    {
        // Generate all dates
        $dates = [];
        for ($i = 0; $i <= $days; $i++) {
            $dates[] = $startDate->modify("+{$i} days")->format('Y-m-d');
        }

        // Group by category
        $categories = [];
        foreach ($data as $row) {
            $cat = $row[$groupField] ?? 'other';
            $dateKey = $row['date'] instanceof \DateTimeInterface
                ? $row['date']->format('Y-m-d')
                : (string) $row['date'];

            if (!isset($categories[$cat])) {
                $categories[$cat] = array_fill_keys($dates, 0);
            }
            if (isset($categories[$cat][$dateKey])) {
                $categories[$cat][$dateKey] = (int) $row['count'];
            }
        }

        // If no data, return empty structure
        if (empty($categories)) {
            return [
                'labels' => $dates,
                'datasets' => [],
            ];
        }

        return [
            'labels' => $dates,
            'datasets' => array_map(fn($cat, $values) => [
                'label' => $this->translateCategory($cat),
                'data' => array_values($values),
            ], array_keys($categories), array_values($categories)),
        ];
    }

    private function formatSimpleTimeSeries(array $data, \DateTimeImmutable $startDate, int $days): array
    {
        $dates = [];
        $values = [];
        for ($i = 0; $i <= $days; $i++) {
            $date = $startDate->modify("+{$i} days")->format('Y-m-d');
            $dates[] = $date;
            $values[$date] = 0;
        }

        foreach ($data as $row) {
            $dateKey = $row['date'] instanceof \DateTimeInterface
                ? $row['date']->format('Y-m-d')
                : (string) $row['date'];
            if (isset($values[$dateKey])) {
                $values[$dateKey] = (int) $row['count'];
            }
        }

        return [
            'labels' => $dates,
            'data' => array_values($values),
        ];
    }

    private function formatEntriesExits(array $entries, array $exits, \DateTimeImmutable $startDate, int $days): array
    {
        $dates = [];
        $entryValues = [];
        $exitValues = [];

        for ($i = 0; $i <= $days; $i++) {
            $date = $startDate->modify("+{$i} days")->format('Y-m-d');
            $dates[] = $date;
            $entryValues[$date] = 0;
            $exitValues[$date] = 0;
        }

        foreach ($entries as $row) {
            $dateKey = $row['date'] instanceof \DateTimeInterface
                ? $row['date']->format('Y-m-d')
                : (string) $row['date'];
            if (isset($entryValues[$dateKey])) {
                $entryValues[$dateKey] = (int) $row['entries'];
            }
        }

        foreach ($exits as $row) {
            $dateKey = $row['date'] instanceof \DateTimeInterface
                ? $row['date']->format('Y-m-d')
                : (string) $row['date'];
            if (isset($exitValues[$dateKey])) {
                $exitValues[$dateKey] = (int) $row['exits'];
            }
        }

        return [
            'labels' => $dates,
            'entries' => array_values($entryValues),
            'exits' => array_values($exitValues),
        ];
    }

    private function formatPieData(array $data): array
    {
        $labels = [];
        $values = [];

        foreach ($data as $row) {
            $labels[] = $this->translateCategory($row['type']);
            $values[] = (int) $row['count'];
        }

        return [
            'labels' => $labels,
            'data' => $values,
        ];
    }

    private function translateCategory(string $key): string
    {
        return match ($key) {
            'incident' => 'Incident',
            'intervention' => 'Intervention',
            'anomalie' => 'Anomalie',
            'technique' => 'Technique',
            'in_progress' => 'En cours',
            'completed' => 'Terminée',
            'abandoned' => 'Abandonnée',
            default => ucfirst($key),
        };
    }

    #[Route('/export/incidents', name: 'admin_analytics_export_incidents', methods: ['GET'])]
    public function exportIncidents(
        Request $request,
        IncidentReportRepository $repo,
        ExportService $export,
    ): Response {
        $period = $request->query->get('period', '30');
        $days = min((int) $period, 365);
        $startDate = new \DateTimeImmutable("-{$days} days");

        $incidents = $repo->createQueryBuilder('i')
            ->leftJoin('i.author', 'a')
            ->where('i.createdAt >= :start')
            ->setParameter('start', $startDate)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $headers = ['Date', 'Type', 'Titre', 'Auteur', 'Lieu'];
        $rows = [];

        foreach ($incidents as $i) {
            $rows[] = [
                $i->getCreatedAt()?->format('d/m/Y H:i') ?? '',
                $this->translateCategory($i->getType()),
                $i->getTitle() ?? '',
                $i->getAuthor()?->getFullName() ?? '',
                $i->getLocation() ?? '',
            ];
        }

        $format = $request->query->get('format', 'csv');
        $filename = sprintf('incidents_%s.%s', date('Y-m-d'), $format === 'excel' ? 'xls' : 'csv');

        if ($format === 'excel') {
            return $export->exportToExcel($headers, $rows, $filename, 'Rapport des incidents');
        }

        return $export->exportToCsv($headers, $rows, $filename);
    }

    #[Route('/export/rounds', name: 'admin_analytics_export_rounds', methods: ['GET'])]
    public function exportRounds(
        Request $request,
        RoundExecutionRepository $repo,
        ExportService $export,
    ): Response {
        $period = $request->query->get('period', '30');
        $days = min((int) $period, 365);
        $startDate = new \DateTimeImmutable("-{$days} days");

        $rounds = $repo->createQueryBuilder('r')
            ->leftJoin('r.agent', 'a')
            ->leftJoin('r.route', 'rt')
            ->where('r.startedAt >= :start')
            ->setParameter('start', $startDate)
            ->orderBy('r.startedAt', 'DESC')
            ->getQuery()
            ->getResult();

        $headers = ['Date début', 'Date fin', 'Parcours', 'Agent', 'Statut', 'Durée (min)'];
        $rows = [];

        foreach ($rounds as $r) {
            $duration = '';
            if ($r->getStartedAt() && $r->getCompletedAt()) {
                $diff = $r->getCompletedAt()->getTimestamp() - $r->getStartedAt()->getTimestamp();
                $duration = round($diff / 60);
            }

            $rows[] = [
                $r->getStartedAt()?->format('d/m/Y H:i') ?? '',
                $r->getCompletedAt()?->format('d/m/Y H:i') ?? '',
                $r->getRoute()?->getName() ?? '',
                $r->getAgent()?->getFullName() ?? '',
                $this->translateCategory($r->getStatus() ?? ''),
                $duration,
            ];
        }

        $format = $request->query->get('format', 'csv');
        $filename = sprintf('rondes_%s.%s', date('Y-m-d'), $format === 'excel' ? 'xls' : 'csv');

        if ($format === 'excel') {
            return $export->exportToExcel($headers, $rows, $filename, 'Rapport des rondes');
        }

        return $export->exportToCsv($headers, $rows, $filename);
    }

    #[Route('/export/controles', name: 'admin_analytics_export_controles', methods: ['GET'])]
    public function exportControles(
        Request $request,
        ControleVehiculeRepository $repo,
        ExportService $export,
    ): Response {
        $period = $request->query->get('period', '30');
        $days = min((int) $period, 365);
        $startDate = new \DateTimeImmutable("-{$days} days");

        $controles = $repo->createQueryBuilder('c')
            ->leftJoin('c.agent', 'a')
            ->where('c.dateControle >= :start')
            ->setParameter('start', $startDate)
            ->orderBy('c.dateControle', 'DESC')
            ->getQuery()
            ->getResult();

        $headers = ['Date', 'Agent', 'Immatriculation', 'Marque', 'Conforme'];
        $rows = [];

        foreach ($controles as $c) {
            $rows[] = [
                $c->getDateControle()?->format('d/m/Y H:i') ?? '',
                $c->getAgent()?->getFullName() ?? '',
                $c->getImmatriculation() ?? '',
                $c->getMarque() ?? '',
                $c->isConforme() ? 'Oui' : 'Non',
            ];
        }

        $format = $request->query->get('format', 'csv');
        $filename = sprintf('controles_%s.%s', date('Y-m-d'), $format === 'excel' ? 'xls' : 'csv');

        if ($format === 'excel') {
            return $export->exportToExcel($headers, $rows, $filename, 'Rapport des contrôles véhicules');
        }

        return $export->exportToCsv($headers, $rows, $filename);
    }
}
