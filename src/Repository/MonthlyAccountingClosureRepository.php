<?php

namespace App\Repository;

use App\Entity\MonthlyAccountingClosure;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MonthlyAccountingClosure>
 */
class MonthlyAccountingClosureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MonthlyAccountingClosure::class);
    }

    /**
     * Trouve une clôture pour un mois donné
     */
    public function findByYearMonth(int $year, int $month): ?MonthlyAccountingClosure
    {
        return $this->findOneBy(['year' => $year, 'month' => $month]);
    }

    /**
     * Vérifie si un mois est clôturé
     */
    public function isMonthClosed(int $year, int $month): bool
    {
        $closure = $this->findByYearMonth($year, $month);
        return $closure && $closure->isClosed();
    }

    /**
     * Vérifie si une date est dans un mois clôturé
     */
    public function isDateInClosedMonth(\DateTimeImmutable $date): bool
    {
        $year = (int)$date->format('Y');
        $month = (int)$date->format('m');
        return $this->isMonthClosed($year, $month);
    }

    /**
     * Trouve toutes les clôtures d'une année
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.year = :year')
            ->setParameter('year', $year)
            ->orderBy('c.month', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve toutes les clôtures
     */
    public function findAllClosures(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.year', 'DESC')
            ->addOrderBy('c.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les clôtures ouvertes (non clôturées)
     */
    public function findOpenClosures(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isClosed = false')
            ->orderBy('c.year', 'DESC')
            ->addOrderBy('c.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les clôtures fermées
     */
    public function findClosedClosures(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isClosed = true')
            ->orderBy('c.year', 'DESC')
            ->addOrderBy('c.month', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre de mois clôturés pour une année
     */
    public function countClosedMonthsForYear(int $year): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.year = :year')
            ->andWhere('c.isClosed = true')
            ->setParameter('year', $year)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Calcule le solde cumulé jusqu'à une date donnée
     */
    public function calculateCumulativeBalanceUntil(\DateTimeImmutable $date): float
    {
        $year = (int)$date->format('Y');
        $month = (int)$date->format('m');

        $result = $this->createQueryBuilder('c')
            ->select('SUM(c.balance)')
            ->where('c.year < :year OR (c.year = :year AND c.month <= :month)')
            ->andWhere('c.isClosed = true')
            ->setParameter('year', $year)
            ->setParameter('month', $month)
            ->getQuery()
            ->getSingleScalarResult();

        return (float)($result ?? 0);
    }

    /**
     * Trouve le dernier mois clôturé
     */
    public function findLastClosedMonth(): ?MonthlyAccountingClosure
    {
        return $this->createQueryBuilder('c')
            ->where('c.isClosed = true')
            ->orderBy('c.year', 'DESC')
            ->addOrderBy('c.month', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve le mois en cours ou le crée s'il n'existe pas
     */
    public function findOrCreateCurrentMonth(): MonthlyAccountingClosure
    {
        $now = new \DateTimeImmutable();
        $year = (int)$now->format('Y');
        $month = (int)$now->format('m');

        $closure = $this->findByYearMonth($year, $month);

        if (!$closure) {
            $closure = new MonthlyAccountingClosure();
            $closure->setYear($year);
            $closure->setMonth($month);

            // Définit les dates de début et fin
            $periodStart = new \DateTimeImmutable("$year-$month-01");
            $periodEnd = $periodStart->modify('last day of this month');

            $closure->setPeriodStart($periodStart);
            $closure->setPeriodEnd($periodEnd);
        }

        return $closure;
    }
}
