<?php

namespace App\Repository;

use App\Entity\TimeOff;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TimeOffRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TimeOff::class);
    }

    /**
     * Trouve toutes les demandes en attente de validation
     * @return TimeOff[]
     */
    public function findPending(): array
    {
        return $this->createQueryBuilder('t')
            ->leftJoin('t.user', 'u')->addSelect('u')
            ->andWhere('t.status = :status')
            ->setParameter('status', TimeOff::STATUS_PENDING)
            ->orderBy('t.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les congés pour une période donnée
     * @return TimeOff[]
     */
    public function findForPeriod(\DateTimeInterface $start, \DateTimeInterface $end, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.user', 'u')->addSelect('u')
            ->andWhere('t.startDate <= :end')
            ->andWhere('t.endDate >= :start')
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if ($status) {
            $qb->andWhere('t.status = :status')->setParameter('status', $status);
        }

        return $qb->orderBy('t.startDate', 'ASC')->getQuery()->getResult();
    }

    /**
     * Trouve les congés approuvés pour une période (pour affichage planning)
     * @return TimeOff[]
     */
    public function findApprovedForPeriod(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->findForPeriod($start, $end, TimeOff::STATUS_APPROVED);
    }

    /**
     * Trouve les congés d'un agent pour une période
     * @return TimeOff[]
     */
    public function findForUserAndPeriod(
        User $user,
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): array {
        return $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->andWhere('t.startDate <= :end')
            ->andWhere('t.endDate >= :start')
            ->setParameter('user', $user)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('t.startDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre de jours de CP pris par un agent sur une année
     */
    public function countCPDaysForYear(User $user, int $year): int
    {
        $tz = new \DateTimeZone('Europe/Paris');
        $start = new \DateTime("$year-01-01", $tz);
        $end = new \DateTime("$year-12-31", $tz);

        $timeOffs = $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->andWhere('t.type = :type')
            ->andWhere('t.status = :status')
            ->andWhere('t.startDate <= :end')
            ->andWhere('t.endDate >= :start')
            ->setParameter('user', $user)
            ->setParameter('type', TimeOff::TYPE_CP)
            ->setParameter('status', TimeOff::STATUS_APPROVED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();

        $totalDays = 0;
        foreach ($timeOffs as $timeOff) {
            $totalDays += $timeOff->getDaysCount();
        }

        return $totalDays;
    }

    /**
     * Trouve toutes les demandes d'un agent
     * @return TimeOff[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->setParameter('user', $user)
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si un agent a un congé approuvé sur une période
     */
    public function hasApprovedLeaveOnPeriod(
        User $user,
        \DateTimeInterface $start,
        \DateTimeInterface $end
    ): bool {
        $count = $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.user = :user')
            ->andWhere('t.status = :status')
            ->andWhere('t.startDate <= :end')
            ->andWhere('t.endDate >= :start')
            ->setParameter('user', $user)
            ->setParameter('status', TimeOff::STATUS_APPROVED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Statistiques des congés par type pour un agent
     */
    public function getStatsForUser(User $user, int $year): array
    {
        $tz = new \DateTimeZone('Europe/Paris');
        $start = new \DateTime("$year-01-01", $tz);
        $end = new \DateTime("$year-12-31", $tz);

        $timeOffs = $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->andWhere('t.status = :status')
            ->andWhere('t.startDate >= :start')
            ->andWhere('t.endDate <= :end')
            ->setParameter('user', $user)
            ->setParameter('status', TimeOff::STATUS_APPROVED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();

        $stats = [];
        foreach (TimeOff::TYPES as $typeKey => $typeLabel) {
            $stats[$typeKey] = [
                'label' => $typeLabel,
                'days' => 0,
                'count' => 0,
            ];
        }

        foreach ($timeOffs as $timeOff) {
            $type = $timeOff->getType();
            $stats[$type]['days'] += $timeOff->getDaysCount();
            $stats[$type]['count']++;
        }

        return $stats;
    }

    /**
     * Compte le nombre de jours consommés pour un type de congé spécifique sur une année
     */
    public function countDaysByType(User $user, int $year, string $type): float
    {
        $tz = new \DateTimeZone('Europe/Paris');
        $start = new \DateTime("$year-01-01", $tz);
        $end = new \DateTime("$year-12-31", $tz);

        $timeOffs = $this->createQueryBuilder('t')
            ->andWhere('t.user = :user')
            ->andWhere('t.type = :type')
            ->andWhere('t.status = :status')
            ->andWhere('t.startDate >= :start')
            ->andWhere('t.endDate <= :end')
            ->setParameter('user', $user)
            ->setParameter('type', $type)
            ->setParameter('status', TimeOff::STATUS_APPROVED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();

        $totalDays = 0;
        foreach ($timeOffs as $timeOff) {
            $totalDays += $timeOff->getDaysCount();
        }

        return $totalDays;
    }
}
