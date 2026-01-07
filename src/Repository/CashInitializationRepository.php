<?php

namespace App\Repository;

use App\Entity\CashInitialization;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CashInitialization>
 */
class CashInitializationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CashInitialization::class);
    }

    /**
     * Trouve l'initialisation la plus récente
     */
    public function findLatest(): ?CashInitialization
    {
        return $this->createQueryBuilder('ci')
            ->orderBy('ci.initDate', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Vérifie si une initialisation existe pour une date donnée
     */
    public function existsForDate(\DateTimeImmutable $date): bool
    {
        $count = $this->createQueryBuilder('ci')
            ->select('COUNT(ci.id)')
            ->where('ci.initDate = :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Trouve l'initialisation pour une date donnée
     */
    public function findByDate(\DateTimeImmutable $date): ?CashInitialization
    {
        return $this->findOneBy(['initDate' => $date]);
    }

    /**
     * Calcule le total des initialisations jusqu'à une date
     */
    public function calculateTotalUntil(\DateTimeImmutable $date): float
    {
        $result = $this->createQueryBuilder('ci')
            ->select('SUM(ci.initialCashAmount)')
            ->where('ci.initDate <= :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->getSingleScalarResult();

        return (float)($result ?? 0);
    }
}
