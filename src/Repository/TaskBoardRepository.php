<?php

namespace App\Repository;

use App\Entity\TaskBoard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TaskBoard>
 */
class TaskBoardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TaskBoard::class);
    }

    /**
     * Retourne le board courant pour une date + shift donnés.
     * S’il n’existe pas, il est créé UNE SEULE FOIS.
     *
     * Règle métier respectée :
     * - 1 board / jour / shift
     * - aucune création implicite ailleurs
     */
    public function getOrCreateCurrentBoard(
        \DateTimeImmutable $boardDate,
        string $shift
    ): TaskBoard {
        $em = $this->getEntityManager();

        $board = $this->findOneBy([
            'boardDate' => $boardDate,
            'shift'     => $shift,
        ]);

        if ($board !== null) {
            return $board;
        }

        $board = new TaskBoard($boardDate, $shift);

        $em->persist($board);
        $em->flush();

        return $board;
    }

    /**
     * Historique (plus récent en premier) pour un shift.
     *
     * @return TaskBoard[]
     */
    public function findHistory(string $shift, int $limit = 50): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.shift = :s')
            ->setParameter('s', $shift)
            ->orderBy('b.boardDate', 'DESC')
            ->addOrderBy('b.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
