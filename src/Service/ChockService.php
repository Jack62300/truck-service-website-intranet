<?php

namespace App\Service;

use App\Entity\ChockLoan;
use App\Entity\Consumable;
use App\Entity\ConsumableLog;
use App\Entity\User;
use App\Repository\ChockLoanRepository;
use App\Repository\ConsumableRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de gestion des prêts de calles de bois
 */
class ChockService
{
    private const CONSUMABLE_NAME = 'Calles de bois';

    public function __construct(
        private EntityManagerInterface $em,
        private ChockLoanRepository $chockLoanRepository,
        private ConsumableRepository $consumableRepository
    ) {
    }

    /**
     * Prête des calles pour un emplacement de parking
     */
    public function loanChocks(
        string $parkingArea,
        string $spotId,
        string $plate,
        User $user
    ): ?ChockLoan {
        $consumable = $this->findChockConsumable();
        if (!$consumable) {
            return null;
        }

        // Vérifier si un prêt actif existe déjà pour cet emplacement
        $existingLoan = $this->chockLoanRepository->findActiveLoanForSpot($parkingArea, $spotId);
        if ($existingLoan) {
            return $existingLoan;
        }

        $quantity = ChockLoan::QUANTITY_PER_SPOT;
        $stockBefore = (float) $consumable->getCurrentStock();
        $stockAfter = $stockBefore - $quantity;

        // Créer l'enregistrement de prêt
        $loan = new ChockLoan();
        $loan->setConsumable($consumable)
            ->setPlate($plate)
            ->setParkingArea($parkingArea)
            ->setSpotId($spotId)
            ->setQuantity($quantity)
            ->setLoanedBy($user);

        // Mettre à jour le stock du consommable
        $consumable->setCurrentStock((string) $stockAfter);
        $consumable->setUpdatedAt(new \DateTimeImmutable());

        // Créer le log de consommable
        $log = new ConsumableLog();
        $log->setConsumable($consumable)
            ->setAction('usage')
            ->setQuantity((string) $quantity)
            ->setStockBefore((string) $stockBefore)
            ->setStockAfter((string) $stockAfter)
            ->setNote(sprintf('Prêt calles - %s - %s', $loan->getSpotLabel(), $plate))
            ->setAuthor($user);

        $this->em->persist($loan);
        $this->em->persist($log);
        $this->em->flush();

        return $loan;
    }

    /**
     * Restitue les calles d'un emplacement de parking
     */
    public function returnChocks(
        string $parkingArea,
        string $spotId,
        User $user
    ): ?ChockLoan {
        $loan = $this->chockLoanRepository->findActiveLoanForSpot($parkingArea, $spotId);
        if (!$loan) {
            return null;
        }

        return $this->returnLoan($loan, $user);
    }

    /**
     * Restitue un prêt spécifique par son ID
     */
    public function returnLoanById(int $loanId, User $user): ?ChockLoan
    {
        $loan = $this->chockLoanRepository->find($loanId);
        if (!$loan || !$loan->isLoaned()) {
            return null;
        }

        return $this->returnLoan($loan, $user);
    }

    /**
     * Logique commune de restitution
     */
    private function returnLoan(ChockLoan $loan, User $user): ChockLoan
    {
        $consumable = $loan->getConsumable();
        $quantity = $loan->getQuantity();
        $stockBefore = (float) $consumable->getCurrentStock();
        $stockAfter = $stockBefore + $quantity;

        // Marquer le prêt comme retourné
        $loan->markAsReturned($user);

        // Remettre les calles en stock
        $consumable->setCurrentStock((string) $stockAfter);
        $consumable->setUpdatedAt(new \DateTimeImmutable());

        // Créer le log de consommable
        $log = new ConsumableLog();
        $log->setConsumable($consumable)
            ->setAction('restock')
            ->setQuantity((string) $quantity)
            ->setStockBefore((string) $stockBefore)
            ->setStockAfter((string) $stockAfter)
            ->setNote(sprintf('Retour calles - %s - %s', $loan->getSpotLabel(), $loan->getPlate()))
            ->setAuthor($user);

        $this->em->persist($log);
        $this->em->flush();

        return $loan;
    }

    /**
     * Trouve le consommable "Calles de bois"
     */
    public function findChockConsumable(): ?Consumable
    {
        return $this->consumableRepository->findOneBy([
            'name' => self::CONSUMABLE_NAME,
            'isActive' => true,
        ]);
    }

    /**
     * Récupère les statistiques des prêts
     */
    public function getStats(): array
    {
        return $this->chockLoanRepository->getStats();
    }

    /**
     * Récupère les prêts actifs
     * @return ChockLoan[]
     */
    public function getActiveLoans(): array
    {
        return $this->chockLoanRepository->findActiveLoans();
    }

    /**
     * Récupère l'historique paginé
     */
    public function getHistory(int $page = 1, int $limit = 50, ?string $statusFilter = null): array
    {
        return $this->chockLoanRepository->findAllPaginated($page, $limit, $statusFilter);
    }

    /**
     * Recherche par plaque d'immatriculation
     * @return ChockLoan[]
     */
    public function searchByPlate(string $plate): array
    {
        return $this->chockLoanRepository->findByPlate($plate);
    }
}
