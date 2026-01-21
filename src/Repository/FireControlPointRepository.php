<?php

namespace App\Repository;

use App\Entity\FireControlPoint;
use App\Entity\FireEquipmentType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FireControlPoint>
 */
class FireControlPointRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FireControlPoint::class);
    }

    public function save(FireControlPoint $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(FireControlPoint $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return FireControlPoint[]
     */
    public function findByType(FireEquipmentType $type): array
    {
        return $this->createQueryBuilder('cp')
            ->where('cp.type = :type')
            ->setParameter('type', $type)
            ->orderBy('cp.displayOrder', 'ASC')
            ->addOrderBy('cp.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControlPoint[]
     */
    public function findActiveByType(FireEquipmentType $type): array
    {
        return $this->createQueryBuilder('cp')
            ->where('cp.type = :type')
            ->andWhere('cp.isActive = :active')
            ->setParameter('type', $type)
            ->setParameter('active', true)
            ->orderBy('cp.displayOrder', 'ASC')
            ->addOrderBy('cp.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControlPoint[]
     */
    public function findAllWithType(): array
    {
        return $this->createQueryBuilder('cp')
            ->join('cp.type', 't')
            ->orderBy('t.name', 'ASC')
            ->addOrderBy('cp.displayOrder', 'ASC')
            ->addOrderBy('cp.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countByType(FireEquipmentType $type): int
    {
        return (int) $this->createQueryBuilder('cp')
            ->select('COUNT(cp.id)')
            ->where('cp.type = :type')
            ->setParameter('type', $type)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
