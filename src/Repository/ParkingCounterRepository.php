<?php

namespace App\Repository;

use App\Entity\ParkingCounter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ParkingCounterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParkingCounter::class);
    }

    public function getOrCreate(string $key, int $default = 0): ParkingCounter
    {
        $counter = $this->find($key);
        if (!$counter) {
            $counter = new ParkingCounter($key, $default);
            $this->getEntityManager()->persist($counter);
        }
        return $counter;
    }
}
