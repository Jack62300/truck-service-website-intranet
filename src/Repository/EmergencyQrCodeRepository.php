<?php

namespace App\Repository;

use App\Entity\EmergencyQrCode;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmergencyQrCode>
 */
class EmergencyQrCodeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmergencyQrCode::class);
    }

    /**
     * @return EmergencyQrCode[]
     */
    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('q')
            ->orderBy('q.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return EmergencyQrCode[]
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('q')
            ->where('q.isActive = true')
            ->orderBy('q.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByToken(string $token): ?EmergencyQrCode
    {
        return $this->findOneBy(['token' => $token]);
    }
}
