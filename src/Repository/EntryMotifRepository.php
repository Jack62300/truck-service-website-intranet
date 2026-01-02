<?php

namespace App\Repository;

use App\Entity\EntryMotif;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EntryMotif>
 */
class EntryMotifRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EntryMotif::class);
    }

    /**
     * Liste triée pour alimenter les formulaires (optionnel mais utile)
     *
     * @return EntryMotif[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('m')
            ->orderBy('m.label', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
