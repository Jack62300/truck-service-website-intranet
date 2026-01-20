<?php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\ClientPhoto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ClientPhoto>
 */
class ClientPhotoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ClientPhoto::class);
    }

    public function findByClient(Client $client): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.client = :client')
            ->setParameter('client', $client)
            ->orderBy('p.position', 'ASC')
            ->addOrderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getNextPosition(Client $client): int
    {
        $result = $this->createQueryBuilder('p')
            ->select('MAX(p.position)')
            ->where('p.client = :client')
            ->setParameter('client', $client)
            ->getQuery()
            ->getSingleScalarResult();

        return ($result ?? 0) + 1;
    }
}
