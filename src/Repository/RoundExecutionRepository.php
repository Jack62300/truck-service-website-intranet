<?php

namespace App\Repository;

use App\Entity\RoundExecution;
use App\Entity\ScheduledRound;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RoundExecution>
 */
class RoundExecutionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RoundExecution::class);
    }

    /**
     * Find current in-progress round for an agent with eager loading
     */
    public function findInProgressForAgent(User $agent): ?RoundExecution
    {
        return $this->createQueryBuilder('re')
            ->leftJoin('re.route', 'r')->addSelect('r')
            ->leftJoin('r.routeCheckpoints', 'rc')->addSelect('rc')
            ->leftJoin('rc.checkpoint', 'c')->addSelect('c')
            ->leftJoin('re.scans', 's')->addSelect('s')
            ->where('re.agent = :agent')
            ->andWhere('re.status = :status')
            ->setParameter('agent', $agent)
            ->setParameter('status', RoundExecution::STATUS_IN_PROGRESS)
            ->orderBy('re.startedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find completed executions between dates with eager loading
     */
    public function findCompletedBetween(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('re')
            ->leftJoin('re.route', 'r')->addSelect('r')
            ->leftJoin('re.agent', 'a')->addSelect('a')
            ->where('re.status = :status')
            ->andWhere('re.completedAt BETWEEN :start AND :end')
            ->setParameter('status', RoundExecution::STATUS_COMPLETED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('re.completedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find executions by filters with pagination
     */
    public function findByFiltersPaginated(array $filters, int $page = 1, int $limit = 20): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('re')
            ->leftJoin('re.route', 'r')->addSelect('r')
            ->leftJoin('re.agent', 'a')->addSelect('a');

        if (!empty($filters['agent'])) {
            $qb->andWhere('re.agent = :agent')
                ->setParameter('agent', $filters['agent']);
        }

        if (!empty($filters['route'])) {
            $qb->andWhere('re.route = :route')
                ->setParameter('route', $filters['route']);
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('re.status = :status')
                ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['dateFrom'])) {
            $qb->andWhere('re.startedAt >= :dateFrom')
                ->setParameter('dateFrom', $filters['dateFrom']);
        }

        if (!empty($filters['dateTo'])) {
            $qb->andWhere('re.startedAt <= :dateTo')
                ->setParameter('dateTo', $filters['dateTo']);
        }

        if (!empty($filters['sector'])) {
            $qb->andWhere('r.sector = :sector')
                ->setParameter('sector', $filters['sector']);
        }

        $qb->orderBy('re.startedAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = (int) max(1, (int) ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'limit' => $limit,
        ];
    }

    /**
     * Find executions by filters (legacy - no pagination)
     */
    public function findByFilters(array $filters): array
    {
        $result = $this->findByFiltersPaginated($filters, 1, 1000);
        return $result['items'];
    }

    /**
     * Find execution for a scheduled round on a specific date
     */
    public function findForScheduledRound(ScheduledRound $round, \DateTimeInterface $date): ?RoundExecution
    {
        $startOfDay = (clone $date)->setTime(0, 0, 0);
        $endOfDay = (clone $date)->setTime(23, 59, 59);

        return $this->createQueryBuilder('re')
            ->where('re.scheduledRound = :round')
            ->andWhere('re.startedAt BETWEEN :start AND :end')
            ->setParameter('round', $round)
            ->setParameter('start', $startOfDay)
            ->setParameter('end', $endOfDay)
            ->orderBy('re.startedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get completion statistics for an agent
     */
    public function getCompletionStats(User $agent, int $year, int $month): array
    {
        $start = new \DateTime("$year-$month-01 00:00:00");
        $end = (clone $start)->modify('last day of this month')->setTime(23, 59, 59);

        $qb = $this->createQueryBuilder('re');
        $qb->select('COUNT(re.id) as total')
            ->addSelect('SUM(CASE WHEN re.status = :completed THEN 1 ELSE 0 END) as completed')
            ->addSelect('SUM(CASE WHEN re.status = :abandoned THEN 1 ELSE 0 END) as abandoned')
            ->where('re.agent = :agent')
            ->andWhere('re.startedAt BETWEEN :start AND :end')
            ->setParameter('agent', $agent)
            ->setParameter('completed', RoundExecution::STATUS_COMPLETED)
            ->setParameter('abandoned', RoundExecution::STATUS_ABANDONED)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        return $qb->getQuery()->getSingleResult();
    }

    /**
     * Count completed rounds for today
     */
    public function countCompletedToday(): int
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = $today->modify('+1 day');

        return (int) $this->createQueryBuilder('re')
            ->select('COUNT(re.id)')
            ->where('re.status = :status')
            ->andWhere('re.completedAt >= :today')
            ->andWhere('re.completedAt < :tomorrow')
            ->setParameter('status', RoundExecution::STATUS_COMPLETED)
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
