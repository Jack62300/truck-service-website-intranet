<?php

namespace App\Repository;

use App\Entity\CashClosure;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CashClosure>
 */
class CashClosureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CashClosure::class);
    }

    /**
     * Trouve toutes les clôtures, triées par date décroissante
     */
    public function findAllClosures(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.closureDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les clôtures d'un utilisateur
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.closedBy = :user')
            ->setParameter('user', $user)
            ->orderBy('c.closureDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les clôtures sur une période
     */
    public function findByDateRange(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ): array {
        return $this->createQueryBuilder('c')
            ->where('c.closureDate BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('c.closureDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les clôtures récentes
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.closureDate', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre de clôtures pour un mois donné
     */
    public function countForMonth(int $year, int $month): int
    {
        $start = new \DateTimeImmutable("$year-$month-01 00:00:00");
        $end = $start->modify('last day of this month')->setTime(23, 59, 59);

        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.closureDate BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
