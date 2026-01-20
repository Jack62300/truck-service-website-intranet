<?php

namespace App\Controller\Admin;

use App\Entity\RoundExecution;
use App\Repository\RoundExecutionRepository;
use App\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/round-history')]
#[IsGranted(Permission::PATROL_ADMIN_VIEW)]
class RoundHistoryAdminController extends AbstractController
{
    #[Route('', name: 'admin_round_history')]
    public function index(Request $request, RoundExecutionRepository $repo): Response
    {
        $status = $request->query->get('status');
        $date = $request->query->get('date');

        $qb = $repo->createQueryBuilder('re')
            ->leftJoin('re.route', 'r')
            ->addSelect('r')
            ->leftJoin('re.agent', 'a')
            ->addSelect('a')
            ->leftJoin('re.scans', 's')
            ->addSelect('s')
            ->orderBy('re.startedAt', 'DESC');

        if ($status) {
            $qb->andWhere('re.status = :status')
               ->setParameter('status', $status);
        }

        if ($date) {
            $startOfDay = new \DateTimeImmutable($date . ' 00:00:00');
            $endOfDay = new \DateTimeImmutable($date . ' 23:59:59');
            $qb->andWhere('re.startedAt BETWEEN :start AND :end')
               ->setParameter('start', $startOfDay)
               ->setParameter('end', $endOfDay);
        }

        $executions = $qb->getQuery()->getResult();

        // Stats
        $stats = [
            'total' => count($executions),
            'completed' => count(array_filter($executions, fn($e) => $e->isCompleted())),
            'abandoned' => count(array_filter($executions, fn($e) => $e->isAbandoned())),
            'inProgress' => count(array_filter($executions, fn($e) => $e->isInProgress())),
            'withAnomalies' => count(array_filter($executions, function($e) {
                foreach ($e->getScans() as $scan) {
                    if ($scan->hasAnomaly()) return true;
                }
                return false;
            })),
        ];

        return $this->render('admin/round_history/index.html.twig', [
            'executions' => $executions,
            'stats' => $stats,
            'currentStatus' => $status,
            'currentDate' => $date,
        ]);
    }

    #[Route('/{id}', name: 'admin_round_history_show')]
    public function show(RoundExecution $execution): Response
    {
        return $this->render('admin/round_history/show.html.twig', [
            'execution' => $execution,
        ]);
    }
}
