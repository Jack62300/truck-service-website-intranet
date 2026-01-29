<?php

namespace App\Repository;

use App\Entity\KeyLoan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class KeyLoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, KeyLoan::class);
    }

    public function findOpenLoanForKey(int $keyId): ?KeyLoan
    {
        return $this->createQueryBuilder('l')
            ->join('l.keyEntity', 'k')
            ->andWhere('k.id = :kid')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('kid', $keyId)
            ->orderBy('l.loanedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOverdueNotAlerted(\DateTimeImmutable $limit, int $max = 200): array
    {
        return $this->createQueryBuilder('l')
            ->join('l.keyEntity', 'k')->addSelect('k')
            ->join('l.agent', 'a')->addSelect('a')
            ->andWhere('l.returnedAt IS NULL')
            ->andWhere('l.loanedAt < :limit')
            ->andWhere('l.lastAlertAt IS NULL OR l.lastAlertAt < :alertLimit')
            ->setParameter('limit', $limit)
            ->setParameter('alertLimit', $limit)
            ->orderBy('l.loanedAt', 'ASC')
            ->setMaxResults($max)
            ->getQuery()
            ->getResult();
    }
}
