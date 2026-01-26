<?php

namespace App\Repository;

use App\Entity\EmergencyQrAlert;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmergencyQrAlert>
 */
class EmergencyQrAlertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmergencyQrAlert::class);
    }

    /**
     * @return EmergencyQrAlert[]
     */
    public function findLatest(int $limit = 50): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.qrCode', 'q')
            ->addSelect('q')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return EmergencyQrAlert[]
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.qrCode', 'q')
            ->addSelect('q')
            ->where('a.isActive = true')
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return EmergencyQrAlert[]
     */
    public function findFiltered(?string $dateFrom, ?string $dateTo, ?string $status): array
    {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.qrCode', 'q')
            ->addSelect('q')
            ->orderBy('a.createdAt', 'DESC');

        if ($dateFrom) {
            $qb->andWhere('a.createdAt >= :dateFrom')
               ->setParameter('dateFrom', new \DateTimeImmutable($dateFrom . ' 00:00:00'));
        }

        if ($dateTo) {
            $qb->andWhere('a.createdAt <= :dateTo')
               ->setParameter('dateTo', new \DateTimeImmutable($dateTo . ' 23:59:59'));
        }

        if ($status === 'active') {
            $qb->andWhere('a.isActive = true');
        } elseif ($status === 'resolved') {
            $qb->andWhere('a.isActive = false');
        }

        return $qb->getQuery()->getResult();
    }

    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.isActive = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countToday(): int
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.createdAt >= :today')
            ->andWhere('a.createdAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
