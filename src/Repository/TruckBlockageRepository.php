<?php

namespace App\Repository;

use App\Entity\TruckBlockage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<TruckBlockage>
 */
class TruckBlockageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TruckBlockage::class);
    }

    /**
     * Trouve les blocages ouverts (non clôturés)
     */
    public function findOpenBlockages(): array
    {
        return $this->createQueryBuilder('tb')
            ->andWhere('tb.isClosed = :closed')
            ->setParameter('closed', false)
            ->orderBy('tb.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche les blocages par plaque (insensible à la casse)
     */
    public function findByPlate(string $plate, bool $includeClosed = false): array
    {
        $qb = $this->createQueryBuilder('tb')
            ->andWhere('LOWER(tb.truckPlate) LIKE LOWER(:plate)')
            ->setParameter('plate', '%' . $plate . '%')
            ->orderBy('tb.createdAt', 'DESC');

        if (!$includeClosed) {
            $qb->andWhere('tb.isClosed = :closed')
               ->setParameter('closed', false);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte le nombre total de blocages (avec filtres optionnels)
     */
    public function countBlockages(?string $plate = null, bool $includeClosed = false, ?int $typeId = null): int
    {
        $qb = $this->createQueryBuilder('tb')
            ->select('COUNT(tb.id)');

        if ($plate) {
            $qb->andWhere('LOWER(tb.truckPlate) LIKE LOWER(:plate)')
               ->setParameter('plate', '%' . $plate . '%');
        }

        if ($typeId) {
            $qb->andWhere('tb.blockageType = :typeId')
               ->setParameter('typeId', $typeId);
        }

        if (!$includeClosed) {
            $qb->andWhere('tb.isClosed = :closed')
               ->setParameter('closed', false);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Trouve les blocages avec pagination
     */
    public function findBlockagesWithPagination(int $page, int $limit, ?string $plate = null, bool $includeClosed = false, ?int $typeId = null): array
    {
        $qb = $this->createQueryBuilder('tb')
            ->leftJoin('tb.createdBy', 'u')
            ->addSelect('u')
            ->leftJoin('tb.blockageType', 'bt')
            ->addSelect('bt')
            ->orderBy('tb.createdAt', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if ($plate) {
            $qb->andWhere('LOWER(tb.truckPlate) LIKE LOWER(:plate)')
               ->setParameter('plate', '%' . $plate . '%');
        }

        if ($typeId) {
            $qb->andWhere('tb.blockageType = :typeId')
               ->setParameter('typeId', $typeId);
        }

        if (!$includeClosed) {
            $qb->andWhere('tb.isClosed = :closed')
               ->setParameter('closed', false);
        }

        return $qb->getQuery()->getResult();
    }
}