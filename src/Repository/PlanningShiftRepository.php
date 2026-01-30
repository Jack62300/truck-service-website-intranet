<?php

namespace App\Repository;

use App\Entity\PlanningShift;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PlanningShiftRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlanningShift::class);
    }

    /**
     * @return PlanningShift[]
     */
    public function findFiltered(
        ?User $agent,
        ?\DateTimeInterface $from,
        ?\DateTimeInterface $to,
        ?string $site,
        ?string $poste,
        ?string $statut
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.agents', 'u')->addSelect('u');

        if ($agent) {
            $qb->andWhere(':agent MEMBER OF p.agents')->setParameter('agent', $agent);
        }
        if ($from) {
            $qb->andWhere('p.startAt >= :from')->setParameter('from', $from);
        }
        if ($to) {
            $qb->andWhere('p.endAt <= :to')->setParameter('to', $to);
        }
        if ($site) {
            $qb->andWhere('p.site = :site')->setParameter('site', $site);
        }
        if ($poste) {
            $qb->andWhere('p.poste = :poste')->setParameter('poste', $poste);
        }
        if ($statut) {
            $qb->andWhere('p.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb->orderBy('p.startAt', 'ASC')->getQuery()->getResult();
    }

    public function findBetween(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.startAt < :end')
            ->andWhere('p.endAt > :start')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les postes pour un agent sur une période (compatible ManyToMany)
     */
    public function findForAgentBetween(
        User $agent,
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): array {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.agents', 'u')->addSelect('u')
            ->andWhere(':agent MEMBER OF p.agents')
            ->andWhere('p.startAt < :end')
            ->andWhere('p.endAt > :start')
            ->setParameter('agent', $agent)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('p.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Alias pour compatibilité
     */
    public function findForUserBetween(
        User $user,
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): array {
        return $this->findForAgentBetween($user, $start, $end);
    }

    /**
     * @return PlanningShift[]
     */
    public function findForAgentInRange(User $agent, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return $this->findFiltered($agent, $from, $to, null, null, null);
    }

    /**
     * Trouve tous les postes avec leurs agents pour une période (optimisé pour calendrier)
     */
    public function findForPeriodWithAgents(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.agents', 'u')->addSelect('u')
            ->andWhere('p.startAt < :end')
            ->andWhere('p.endAt > :start')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('p.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return int[]
     */
    public function findDistinctYears(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $rows = $conn->fetchFirstColumn('SELECT DISTINCT YEAR(start_at) AS y FROM planning_shift ORDER BY y ASC');

        return array_map('intval', $rows);
    }

    /**
     * Vérifie si un agent a un conflit d'horaires sur une période
     */
    public function hasConflict(
        User $agent,
        \DateTimeInterface $start,
        \DateTimeInterface $end,
        ?int $excludeShiftId = null
    ): bool {
        $qb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->leftJoin('p.agents', 'u')
            ->andWhere(':agent MEMBER OF p.agents')
            ->andWhere('p.startAt < :end')
            ->andWhere('p.endAt > :start')
            ->setParameter('agent', $agent)
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if ($excludeShiftId) {
            $qb->andWhere('p.id != :excludeId')->setParameter('excludeId', $excludeShiftId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Statistiques mensuelles par agent
     */
    public function getMonthlyStats(User $agent, int $year, int $month): array
    {
        $tz = new \DateTimeZone('Europe/Paris');
        $start = new \DateTimeImmutable("$year-$month-01 00:00:00", $tz);
        $end = $start->modify('last day of this month 23:59:59');

        $shifts = $this->findForAgentBetween($agent, $start, $end);

        $totalHours = 0;
        $totalShifts = count($shifts);
        $sites = [];
        $postes = [];

        foreach ($shifts as $shift) {
            $totalHours += $shift->getDurationInHours();
            $sites[$shift->getSite()] = ($sites[$shift->getSite()] ?? 0) + 1;
            $postes[$shift->getPoste()] = ($postes[$shift->getPoste()] ?? 0) + 1;
        }

        return [
            'totalHours' => $totalHours,
            'totalShifts' => $totalShifts,
            'sites' => $sites,
            'postes' => $postes,
        ];
    }
}
