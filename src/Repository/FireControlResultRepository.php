<?php

namespace App\Repository;

use App\Entity\FireControl;
use App\Entity\FireControlResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FireControlResult>
 */
class FireControlResultRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FireControlResult::class);
    }

    public function save(FireControlResult $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(FireControlResult $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return FireControlResult[]
     */
    public function findByControl(FireControl $control): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.controlPoint', 'cp')
            ->where('r.control = :control')
            ->setParameter('control', $control)
            ->orderBy('cp.displayOrder', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControlResult[]
     */
    public function findFailedByControl(FireControl $control): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.controlPoint', 'cp')
            ->where('r.control = :control')
            ->andWhere('r.isOk = :notOk')
            ->setParameter('control', $control)
            ->setParameter('notOk', false)
            ->orderBy('cp.displayOrder', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
