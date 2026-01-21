<?php

namespace App\Repository;

use App\Entity\FireControl;
use App\Entity\FireEquipment;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FireControl>
 */
class FireControlRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FireControl::class);
    }

    public function save(FireControl $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(FireControl $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return FireControl[]
     */
    public function findByEquipment(FireEquipment $equipment, int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.equipment = :equipment')
            ->setParameter('equipment', $equipment)
            ->orderBy('c.controlledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControl[]
     */
    public function findByAgent(User $agent, int $limit = 50): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.equipment', 'e')
            ->join('e.type', 't')
            ->where('c.agent = :agent')
            ->setParameter('agent', $agent)
            ->orderBy('c.controlledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControl[]
     */
    public function findRecent(int $limit = 50): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.equipment', 'e')
            ->join('e.type', 't')
            ->join('c.agent', 'a')
            ->orderBy('c.controlledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControl[]
     */
    public function findTodayControls(): array
    {
        $today = new \DateTime('today');

        return $this->createQueryBuilder('c')
            ->join('c.equipment', 'e')
            ->join('e.type', 't')
            ->join('c.agent', 'a')
            ->where('c.controlledAt >= :today')
            ->setParameter('today', $today)
            ->orderBy('c.controlledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControl[]
     */
    public function findWithAnomalies(int $limit = 50): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.equipment', 'e')
            ->join('e.type', 't')
            ->where('c.status != :ok')
            ->setParameter('ok', FireControl::STATUS_OK)
            ->orderBy('c.controlledAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countTodayControls(): int
    {
        $today = new \DateTime('today');

        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.controlledAt >= :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countTodayAnomalies(): int
    {
        $today = new \DateTime('today');

        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.controlledAt >= :today')
            ->andWhere('c.status != :ok')
            ->setParameter('today', $today)
            ->setParameter('ok', FireControl::STATUS_OK)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return FireControl[]
     */
    public function findByDateRange(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.equipment', 'e')
            ->join('e.type', 't')
            ->join('c.agent', 'a')
            ->where('c.controlledAt >= :start')
            ->andWhere('c.controlledAt <= :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('c.controlledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return FireControl[]
     */
    public function findByAgentAndDateRange(User $agent, \DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('c')
            ->join('c.equipment', 'e')
            ->join('e.type', 't')
            ->where('c.agent = :agent')
            ->andWhere('c.controlledAt >= :start')
            ->andWhere('c.controlledAt <= :end')
            ->setParameter('agent', $agent)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('c.controlledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
