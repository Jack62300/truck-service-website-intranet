<?php

namespace App\Controller;

use App\Repository\PlanningShiftRepository;
use App\Repository\TimeOffRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use App\Service\OvertimeCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/planning/stats', name: 'planning_stats_')]
#[IsGranted(Permission::PLANNING_VIEW_ALL)]
class PlanningStatsController extends AbstractController
{
    /**
     * Page principale des statistiques
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        Request $request,
        UserRepository $userRepo,
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo
    ): Response {
        $year = $request->query->getInt('year', (int) date('Y'));
        $month = $request->query->getInt('month', (int) date('n'));

        // Récupérer tous les agents actifs
        $users = $userRepo->findBy(['isActive' => true], ['nom' => 'ASC']);

        $statsPerUser = [];
        foreach ($users as $user) {
            $shiftStats = $shiftRepo->getMonthlyStats($user, $year, $month);
            $timeOffStats = $timeOffRepo->getStatsForUser($user, $year);

            $statsPerUser[] = [
                'user' => $user,
                'shifts' => $shiftStats,
                'timeOffs' => $timeOffStats,
            ];
        }

        // Trier par heures décroissantes
        usort($statsPerUser, fn($a, $b) => $b['shifts']['totalHours'] <=> $a['shifts']['totalHours']);

        // Stats globales
        $totalHours = array_sum(array_column(array_column($statsPerUser, 'shifts'), 'totalHours'));
        $totalShifts = array_sum(array_column(array_column($statsPerUser, 'shifts'), 'totalShifts'));
        $averageHoursPerAgent = count($statsPerUser) > 0 ? $totalHours / count($statsPerUser) : 0;

        $currentYear = (int) date('Y');
        $years = array_unique(array_merge($shiftRepo->findDistinctYears(), [$currentYear, $currentYear + 1, $year]));
        sort($years);

        return $this->render('planning/stats/index.html.twig', [
            'year' => $year,
            'month' => $month,
            'years' => $years,
            'statsPerUser' => $statsPerUser,
            'totalHours' => $totalHours,
            'totalShifts' => $totalShifts,
            'averageHoursPerAgent' => $averageHoursPerAgent,
        ]);
    }

    /**
     * Statistiques détaillées d'un agent
     */
    #[Route('/agent/{id}', name: 'agent', methods: ['GET'])]
    public function agent(
        \App\Entity\User $user,
        Request $request,
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo,
        OvertimeCalculator $overtimeCalculator
    ): Response {
        $year = $request->query->getInt('year', (int) date('Y'));

        // Stats pour chaque mois de l'année
        $monthlyStats = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthlyStats[$month] = $shiftRepo->getMonthlyStats($user, $year, $month);
        }

        // Stats annuelles des congés
        $timeOffStats = $timeOffRepo->getStatsForUser($user, $year);

        // Total annuel
        $yearlyTotalHours = array_sum(array_column($monthlyStats, 'totalHours'));
        $yearlyTotalShifts = array_sum(array_column($monthlyStats, 'totalShifts'));

        // Calcul heures supplémentaires
        $contractHours = $user->getContractHours();
        $overtimeData = [];
        if ($contractHours !== null) {
            foreach ($monthlyStats as $month => $stats) {
                $overtimeData[$month] = $overtimeCalculator->calculate($stats['totalHours'], $contractHours);
            }
        }

        $currentYear = (int) date('Y');
        $years = array_unique(array_merge($shiftRepo->findDistinctYears(), [$currentYear, $currentYear + 1, $year]));
        sort($years);

        return $this->render('planning/stats/agent.html.twig', [
            'user' => $user,
            'year' => $year,
            'years' => $years,
            'monthlyStats' => $monthlyStats,
            'timeOffStats' => $timeOffStats,
            'yearlyTotalHours' => $yearlyTotalHours,
            'yearlyTotalShifts' => $yearlyTotalShifts,
            'contractHours' => $contractHours,
            'overtimeData' => $overtimeData,
        ]);
    }
}
