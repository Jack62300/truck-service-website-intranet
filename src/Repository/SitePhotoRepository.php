<?php

namespace App\Repository;

use App\Entity\SitePhoto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SitePhoto>
 */
class SitePhotoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SitePhoto::class);
    }

    public function findBySiteOrdered(int $siteId): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.site = :siteId')
            ->setParameter('siteId', $siteId)
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getNextPosition(int $siteId): int
    {
        $result = $this->createQueryBuilder('p')
            ->select('MAX(p.position)')
            ->andWhere('p.site = :siteId')
            ->setParameter('siteId', $siteId)
            ->getQuery()
            ->getSingleScalarResult();

        return ($result ?? 0) + 1;
    }
}
