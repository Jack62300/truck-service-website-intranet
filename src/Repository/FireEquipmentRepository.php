<?php

namespace App\Repository;

use App\Entity\FireEquipment;
use App\Entity\FireEquipmentType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FireEquipment>
 */
class FireEquipmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FireEquipment::class);
    }

    public function save(FireEquipment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(FireEquipment $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return FireEquipment[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('e')
            ->join('e.type', 't')
            ->where('e.isActive = true')
            ->andWhere('t.isActive = true')
            ->orderBy('t.displayOrder', 'ASC')
            ->addOrderBy('e.sector', 'ASC')
            ->addOrderBy('e.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireEquipment[]
     */
    public function findByType(FireEquipmentType $type): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.type = :type')
            ->andWhere('e.isActive = true')
            ->setParameter('type', $type)
            ->orderBy('e.sector', 'ASC')
            ->addOrderBy('e.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireEquipment[]
     */
    public function findBySector(string $sector): array
    {
        return $this->createQueryBuilder('e')
            ->join('e.type', 't')
            ->where('e.sector = :sector')
            ->andWhere('e.isActive = true')
            ->andWhere('t.isActive = true')
            ->setParameter('sector', $sector)
            ->orderBy('t.displayOrder', 'ASC')
            ->addOrderBy('e.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return string[]
     */
    public function findAllSectors(): array
    {
        $result = $this->createQueryBuilder('e')
            ->select('DISTINCT e.sector')
            ->where('e.isActive = true')
            ->orderBy('e.sector', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_column($result, 'sector');
    }

    /**
     * @return FireEquipment[]
     */
    public function findAllWithLastControl(): array
    {
        return $this->createQueryBuilder('e')
            ->select('e', 't', 'c')
            ->join('e.type', 't')
            ->leftJoin('e.controls', 'c')
            ->where('e.isActive = true')
            ->andWhere('t.isActive = true')
            ->orderBy('t.displayOrder', 'ASC')
            ->addOrderBy('e.sector', 'ASC')
            ->addOrderBy('e.number', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
