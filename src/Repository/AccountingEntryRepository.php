<?php

namespace App\Repository;

use App\Entity\AccountingEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AccountingEntry>
 */
class AccountingEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AccountingEntry::class);
    }

    /**
     * Génère le prochain numéro d'écriture séquentiel
     * Format: YYYYXXXX (année + numéro séquentiel)
     */
    public function generateNextEntryNumber(): int
    {
        $currentYear = (int)date('Y');
        $yearPrefix = $currentYear * 10000; // Ex: 20260000

        $lastEntry = $this->createQueryBuilder('e')
            ->where('e.entryNumber >= :yearStart')
            ->andWhere('e.entryNumber < :yearEnd')
            ->setParameter('yearStart', $yearPrefix)
            ->setParameter('yearEnd', $yearPrefix + 10000)
            ->orderBy('e.entryNumber', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$lastEntry) {
            // Première écriture de l'année
            return $yearPrefix + 1;
        }

        return $lastEntry->getEntryNumber() + 1;
    }

    /**
     * Trouve toutes les écritures d'une période (non annulées par défaut)
     */
    public function findByDateRange(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        bool $includeCancelled = false
    ): array {
        $qb = $this->createQueryBuilder('e')
            ->where('e.entryDate BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end);

        if (!$includeCancelled) {
            $qb->andWhere('e.isCancelled = false');
        }

        return $qb->orderBy('e.entryNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Calcule le total des recettes sur une période
     */
    public function calculateRecettes(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        bool $includeCancelled = false
    ): float {
        $qb = $this->createQueryBuilder('e')
            ->select('SUM(e.amount)')
            ->where('e.entryDate BETWEEN :start AND :end')
            ->andWhere('e.type = :type')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('type', 'recette');

        if (!$includeCancelled) {
            $qb->andWhere('e.isCancelled = false');
        }

        $result = $qb->getQuery()->getSingleScalarResult();

        return (float)($result ?? 0);
    }

    /**
     * Calcule le total des dépenses sur une période
     */
    public function calculateDepenses(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        bool $includeCancelled = false
    ): float {
        $qb = $this->createQueryBuilder('e')
            ->select('SUM(e.amount)')
            ->where('e.entryDate BETWEEN :start AND :end')
            ->andWhere('e.type = :type')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('type', 'depense');

        if (!$includeCancelled) {
            $qb->andWhere('e.isCancelled = false');
        }

        $result = $qb->getQuery()->getSingleScalarResult();

        return (float)($result ?? 0);
    }

    /**
     * Calcule le solde (recettes - dépenses)
     */
    public function calculateBalance(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
        bool $includeCancelled = false
    ): float {
        $recettes = $this->calculateRecettes($start, $end, $includeCancelled);
        $depenses = $this->calculateDepenses($start, $end, $includeCancelled);

        return $recettes - $depenses;
    }

    /**
     * Résumé mensuel pour export
     */
    public function getMonthlyReport(int $year, int $month): array
    {
        $start = new \DateTimeImmutable("$year-$month-01");
        $end = $start->modify('last day of this month');

        $entries = $this->findByDateRange($start, $end, false);

        $report = [
            'period' => $start->format('F Y'),
            'entries' => $entries,
            'total_recettes' => $this->calculateRecettes($start, $end),
            'total_depenses' => $this->calculateDepenses($start, $end),
            'balance' => $this->calculateBalance($start, $end),
            'count' => count($entries),
        ];

        // Répartition par mode de paiement
        $report['by_payment_method'] = $this->getPaymentMethodBreakdown($start, $end);

        // Répartition par catégorie
        $report['by_category'] = $this->getCategoryBreakdown($start, $end);

        return $report;
    }

    /**
     * Résumé annuel pour export
     */
    public function getAnnualReport(int $year): array
    {
        $start = new \DateTimeImmutable("$year-01-01");
        $end = new \DateTimeImmutable("$year-12-31");

        $entries = $this->findByDateRange($start, $end, false);

        $report = [
            'year' => $year,
            'entries' => $entries,
            'total_recettes' => $this->calculateRecettes($start, $end),
            'total_depenses' => $this->calculateDepenses($start, $end),
            'balance' => $this->calculateBalance($start, $end),
            'count' => count($entries),
        ];

        // Statistiques mensuelles
        $report['monthly_breakdown'] = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthStart = new \DateTimeImmutable("$year-$month-01");
            $monthEnd = $monthStart->modify('last day of this month');

            $report['monthly_breakdown'][$month] = [
                'month' => $monthStart->format('F'),
                'recettes' => $this->calculateRecettes($monthStart, $monthEnd),
                'depenses' => $this->calculateDepenses($monthStart, $monthEnd),
                'balance' => $this->calculateBalance($monthStart, $monthEnd),
            ];
        }

        return $report;
    }

    /**
     * Répartition par mode de paiement
     */
    public function getPaymentMethodBreakdown(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ): array {
        $result = $this->createQueryBuilder('e')
            ->select('e.paymentMethod, SUM(e.amount) as total, COUNT(e.id) as count')
            ->where('e.entryDate BETWEEN :start AND :end')
            ->andWhere('e.isCancelled = false')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->groupBy('e.paymentMethod')
            ->getQuery()
            ->getResult();

        return $result;
    }

    /**
     * Répartition par catégorie
     */
    public function getCategoryBreakdown(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ): array {
        $result = $this->createQueryBuilder('e')
            ->select('e.category, SUM(e.amount) as total, COUNT(e.id) as count')
            ->where('e.entryDate BETWEEN :start AND :end')
            ->andWhere('e.isCancelled = false')
            ->andWhere('e.category IS NOT NULL')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->groupBy('e.category')
            ->orderBy('total', 'DESC')
            ->getQuery()
            ->getResult();

        return $result;
    }

    /**
     * Trouve les écritures récentes
     */
    public function findRecent(int $limit = 20): array
    {
        return $this->createQueryBuilder('e')
            ->orderBy('e.entryNumber', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les écritures en espèces d'une journée
     */
    public function findCashEntriesForDate(\DateTimeImmutable $date): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.entryDate = :date')
            ->andWhere('e.paymentMethod = :cash')
            ->andWhere('e.isCancelled = false')
            ->setParameter('date', $date)
            ->setParameter('cash', 'especes')
            ->orderBy('e.entryNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les écritures annulées
     */
    public function countCancelled(\DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.entryDate BETWEEN :start AND :end')
            ->andWhere('e.isCancelled = true')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
