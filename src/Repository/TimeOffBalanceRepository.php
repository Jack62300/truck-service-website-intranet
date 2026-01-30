<?php

namespace App\Repository;

use App\Entity\TimeOffBalance;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TimeOffBalance>
 */
class TimeOffBalanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TimeOffBalance::class);
    }

    /**
     * Récupère tous les soldes d'un utilisateur pour une année
     */
    public function findByUserAndYear(User $user, int $year): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.year = :year')
            ->setParameter('user', $user)
            ->setParameter('year', $year)
            ->orderBy('b.type', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère le solde d'un type spécifique pour un utilisateur et une année
     */
    public function findOneByUserYearType(User $user, int $year, string $type): ?TimeOffBalance
    {
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.year = :year')
            ->andWhere('b.type = :type')
            ->setParameter('user', $user)
            ->setParameter('year', $year)
            ->setParameter('type', $type)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Récupère tous les soldes pour une année (tous utilisateurs)
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.user', 'u')
            ->where('b.year = :year')
            ->setParameter('year', $year)
            ->orderBy('u.nom', 'ASC')
            ->addOrderBy('u.prenom', 'ASC')
            ->addOrderBy('b.type', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère tous les soldes groupés par utilisateur pour une année
     */
    /**
     * Récupère toutes les années distinctes ayant des soldes en base
     * @return int[]
     */
    public function findDistinctYears(): array
    {
        $rows = $this->createQueryBuilder('b')
            ->select('DISTINCT b.year')
            ->orderBy('b.year', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $rows);
    }


    public function findGroupedByUser(int $year): array
    {
        $balances = $this->findByYear($year);

        $grouped = [];
        foreach ($balances as $balance) {
            $userId = $balance->getUser()->getId();
            if (!isset($grouped[$userId])) {
                $grouped[$userId] = [
                    'user' => $balance->getUser(),
                    'balances' => [],
                ];
            }
            $grouped[$userId]['balances'][$balance->getType()] = $balance;
        }

        return $grouped;
    }
}
