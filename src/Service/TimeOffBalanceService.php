<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\TimeOffBalanceRepository;
use App\Repository\TimeOffRepository;

/**
 * Service pour calculer les soldes de congés disponibles
 */
class TimeOffBalanceService
{
    public function __construct(
        private TimeOffBalanceRepository $balanceRepo,
        private TimeOffRepository $timeOffRepo
    ) {
    }

    /**
     * Calcule le solde disponible pour un type de congé donné
     *
     * @return array{acquired: float, consumed: float, available: float}
     */
    public function getBalance(User $user, int $year, string $type): array
    {
        // Solde acquis (défini par l'admin)
        $balanceEntity = $this->balanceRepo->findOneByUserYearType($user, $year, $type);
        $acquired = $balanceEntity ? $balanceEntity->getBalance() : 0;

        // Jours consommés (congés validés)
        $consumed = $this->timeOffRepo->countDaysByType($user, $year, $type);

        // Solde disponible
        $available = $acquired - $consumed;

        return [
            'acquired' => $acquired,
            'consumed' => $consumed,
            'available' => $available,
        ];
    }

    /**
     * Calcule tous les soldes pour un utilisateur pour une année
     *
     * @return array<string, array{acquired: float, consumed: float, available: float}>
     */
    public function getAllBalances(User $user, int $year): array
    {
        $types = ['CP', 'RTT', 'Récupération', 'Ancienneté'];
        $balances = [];

        foreach ($types as $type) {
            $balances[$type] = $this->getBalance($user, $year, $type);
        }

        return $balances;
    }
}
