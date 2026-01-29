<?php

namespace App\Repository;

use App\Entity\EmergencyQrAlertRead;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmergencyQrAlertRead>
 */
class EmergencyQrAlertReadRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmergencyQrAlertRead::class);
    }
}
