<?php

namespace App\Repository;

use App\Entity\ParkingData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ParkingData>
 */
class ParkingDataRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParkingData::class);
    }

    public function findMain(): ?ParkingData
    {
        return $this->findOneBy(['dataKey' => 'main']);
    }

    public function save(ParkingData $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
