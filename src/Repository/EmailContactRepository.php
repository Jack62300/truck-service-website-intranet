<?php

namespace App\Repository;

use App\Entity\EmailContact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmailContact>
 */
class EmailContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmailContact::class);
    }

    /**
     * Récupère tous les contacts actifs d'un type donné
     */
    public function findActiveByType(string $type): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.type = :type')
            ->andWhere('e.isActive = :active')
            ->setParameter('type', $type)
            ->setParameter('active', true)
            ->orderBy('e.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère toutes les adresses emails actives d'un type donné
     */
    public function findActiveEmailsByType(string $type): array
    {
        $contacts = $this->findActiveByType($type);
        return array_map(fn($contact) => $contact->getEmail(), $contacts);
    }
}
