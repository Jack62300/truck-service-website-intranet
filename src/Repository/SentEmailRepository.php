<?php

namespace App\Repository;

use App\Entity\SentEmail;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SentEmail>
 */
class SentEmailRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SentEmail::class);
    }

    public function save(SentEmail $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return SentEmail[]
     */
    public function findAllOrderedByDate(): array
    {
        return $this->createQueryBuilder('s')
            ->orderBy('s.sentAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return SentEmail[]
     */
    public function findByTemplate(string $template): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.template = :template')
            ->setParameter('template', $template)
            ->orderBy('s.sentAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return SentEmail[]
     */
    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.status = :status')
            ->setParameter('status', $status)
            ->orderBy('s.sentAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
