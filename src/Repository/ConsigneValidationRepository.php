<?php

namespace App\Repository;

use App\Entity\ConsigneValidation;
use App\Entity\PassageConsigne;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConsigneValidation>
 */
class ConsigneValidationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConsigneValidation::class);
    }

    public function findByConsigne(PassageConsigne $consigne): array
    {
        return $this->createQueryBuilder('cv')
            ->leftJoin('cv.user', 'u')
            ->addSelect('u')
            ->where('cv.consigne = :consigne')
            ->setParameter('consigne', $consigne)
            ->orderBy('cv.validatedAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function hasUserValidated(User $user, PassageConsigne $consigne): bool
    {
        $result = $this->createQueryBuilder('cv')
            ->select('COUNT(cv.id)')
            ->where('cv.user = :user')
            ->andWhere('cv.consigne = :consigne')
            ->setParameter('user', $user)
            ->setParameter('consigne', $consigne)
            ->getQuery()
            ->getSingleScalarResult();

        return $result > 0;
    }
}
