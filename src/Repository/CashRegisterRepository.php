<?php

namespace App\Repository;

use App\Entity\CashRegister;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CashRegister>
 */
class CashRegisterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CashRegister::class);
    }

    /**
     * Trouve ou crée la caisse du jour
     */
    public function findOrCreateToday(\DateTimeImmutable $date = null, $user = null): CashRegister
    {
        $date = $date ?? new \DateTimeImmutable();

        $register = $this->findOneBy(['date' => $date]);

        if (!$register) {
            $register = new CashRegister();
            $register->setDate($date);
            if ($user) {
                $register->setCountedBy($user);
            }
        }

        return $register;
    }

    /**
     * Trouve la caisse d'une date spécifique
     */
    public function findByDate(\DateTimeImmutable $date): ?CashRegister
    {
        return $this->findOneBy(['date' => $date]);
    }

    /**
     * Trouve toutes les caisses d'une période
     */
    public function findByDateRange(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.date BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les caisses avec écart
     */
    public function findWithDifference(float $minDifference = 0.01): array
    {
        return $this->createQueryBuilder('c')
            ->where('ABS(c.difference) >= :min')
            ->setParameter('min', $minDifference)
            ->orderBy('c.date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule l'écart total sur une période
     */
    public function calculateTotalDifference(\DateTimeImmutable $start, \DateTimeImmutable $end): float
    {
        $result = $this->createQueryBuilder('c')
            ->select('SUM(c.difference) as totalDiff')
            ->where('c.date BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();

        return (float)($result ?? 0);
    }

    /**
     * Compte les jours avec caisse enregistrée sur une période
     */
    public function countDays(\DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.date BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouve les dernières caisses enregistrées
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.date', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule les statistiques mensuelles
     */
    public function getMonthlyStats(int $year, int $month): array
    {
        $start = new \DateTimeImmutable("$year-$month-01");
        $end = $start->modify('last day of this month');

        $registers = $this->findByDateRange($start, $end);

        $stats = [
            'total_days' => count($registers),
            'total_cash' => 0.0,
            'total_book' => 0.0,
            'total_difference' => 0.0,
            'balanced_days' => 0,
            'max_difference' => 0.0,
        ];

        foreach ($registers as $register) {
            $stats['total_cash'] += (float)$register->getTotalCash();
            $stats['total_book'] += (float)$register->getTotalBook();
            $stats['total_difference'] += (float)$register->getDifference();

            if ($register->isBalanced()) {
                $stats['balanced_days']++;
            }

            $absDiff = abs((float)$register->getDifference());
            if ($absDiff > $stats['max_difference']) {
                $stats['max_difference'] = $absDiff;
            }
        }

        return $stats;
    }
}
