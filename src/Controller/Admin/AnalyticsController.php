<?php

namespace App\Controller\Admin;

use App\Repository\IncidentReportRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\ControleVehiculeRepository;
use App\Repository\EntryLogRepository;
use App\Repository\PanicAlertRepository;
use App\Security\Permission;
use App\Service\ExportService;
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
        IncidentReportRepository $incidentRepo,
        RoundExecutionRepository $roundRepo,
        ControleVehiculeRepository $controleRepo,
        EntryLogRepository $entryRepo,
        PanicAlertRepository $panicRepo,
    ): JsonResponse {
        $period = $request->query->get('period', '30'); // days
        $days = min((int) $period, 365);

        $startDate = new \DateTimeImmutable("-{$days} days");
        $endDate = new \DateTimeImmutable('now');

        // Incidents par jour et par type
        $incidentsByDay = $incidentRepo->createQueryBuilder('i')
            ->select("DATE(i.createdAt) as date, i.type, COUNT(i.id) as count")
            ->where('i.createdAt >= :start')
            ->setParameter('start', $startDate)
            ->groupBy('date, i.type')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        // Rondes par jour et par statut
        $roundsByDay = $roundRepo->createQueryBuilder('r')
            ->select("DATE(r.startedAt) as date, r.status, COUNT(r.id) as count")
            ->where('r.startedAt >= :start')
            ->setParameter('start', $startDate)
            ->groupBy('date, r.status')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        // Contrôles véhicules par jour
        $controlesByDay = $controleRepo->createQueryBuilder('c')
            ->select("DATE(c.dateControle) as date, COUNT(c.id) as count")
            ->where('c.dateControle >= :start')
            ->setParameter('start', $startDate)
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        // Entrées/sorties par jour
        $entriesByDay = $entryRepo->createQueryBuilder('e')
            ->select("DATE(e.dateEntree) as date, COUNT(e.id) as entries")
            ->where('e.dateEntree >= :start')
            ->setParameter('start', $startDate)
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        $exitsByDay = $entryRepo->createQueryBuilder('e')
            ->select("DATE(e.dateSortie) as date, COUNT(e.id) as exits")
            ->where('e.dateSortie >= :start')
            ->andWhere('e.dateSortie IS NOT NULL')
            ->setParameter('start', $startDate)
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        // Alertes SOS par jour
        $panicByDay = $panicRepo->createQueryBuilder('p')
            ->select("DATE(p.triggeredAt) as date, COUNT(p.id) as count")
            ->where('p.triggeredAt >= :start')
            ->setParameter('start', $startDate)
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->getQuery()
            ->getResult();

        // Statistiques agrégées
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
        $incidentsByType = $incidentRepo->createQueryBuilder('i')
            ->select('i.type, COUNT(i.id) as count')
            ->where('i.createdAt >= :start')
            ->setParameter('start', $startDate)
            ->groupBy('i.type')
            ->getQuery()
            ->getResult();

        return $this->json([
            'period' => $days,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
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
            if (!isset($categories[$cat])) {
                $categories[$cat] = array_fill_keys($dates, 0);
            }
            if (isset($categories[$cat][$row['date']])) {
                $categories[$cat][$row['date']] = (int) $row['count'];
            }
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
            if (isset($values[$row['date']])) {
                $values[$row['date']] = (int) $row['count'];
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
            if (isset($entryValues[$row['date']])) {
                $entryValues[$row['date']] = (int) $row['entries'];
            }
        }

        foreach ($exits as $row) {
            if (isset($exitValues[$row['date']])) {
                $exitValues[$row['date']] = (int) $row['exits'];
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
