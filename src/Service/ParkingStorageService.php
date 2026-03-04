<?php

namespace App\Service;

use App\Entity\ParkingData;
use App\Entity\User;
use App\Repository\ParkingDataRepository;
use App\Repository\PlateHistoryRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service de stockage des données du parking en base de données.
 */
class ParkingStorageService
{
    public function __construct(
        private ParkingDataRepository $repository,
        private EntityManagerInterface $em,
        private ChockService $chockService,
        private PlateHistoryRepository $plateHistoryRepo
    ) {
    }

    /**
     * Récupère toutes les données du parking
     */
    public function getData(): array
    {
        $parkingData = $this->repository->findMain();

        if (!$parkingData) {
            return $this->getEmptyData();
        }

        $data = $parkingData->getData();

        if (!$data) {
            return $this->getEmptyData();
        }

        return $data;
    }

    /**
     * Sauvegarde toutes les données du parking
     */
    public function saveData(array $data): void
    {
        $parkingData = $this->repository->findMain();

        if (!$parkingData) {
            $parkingData = new ParkingData();
            $parkingData->setDataKey('main');
        }

        $parkingData->setData($data);
        $this->repository->save($parkingData, true);
    }

    /**
     * Met à jour une place spécifique
     */
    public function updateSpot(string $parking, string $spotId, ?array $spotData, ?User $user = null): array
    {
        $data = $this->getData();

        // Récupérer l'état précédent pour détecter les changements de calles
        $previousData = $data[$parking][$spotId] ?? null;
        $previousCales = $previousData['cales'] ?? false;
        $newCales = $spotData['cales'] ?? false;
        $plate = $spotData['plate'] ?? ($previousData['plate'] ?? '');

        if ($spotData === null || (empty($spotData['plate']) && empty($spotData['sale']))) {
            // Supprimer la place si pas de données
            // Si des calles étaient prêtées, les retourner
            if ($previousCales && $user) {
                $this->chockService->returnChocks($parking, $spotId, $user);
            }
            unset($data[$parking][$spotId]);
        } else {
            // Gérer le changement de calles
            if ($user && $previousCales !== $newCales) {
                if ($newCales && !$previousCales) {
                    // Prêt de calles
                    $this->chockService->loanChocks($parking, $spotId, $plate, $user);
                } elseif (!$newCales && $previousCales) {
                    // Retour de calles
                    $this->chockService->returnChocks($parking, $spotId, $user);
                }
            }

            $data[$parking][$spotId] = [
                'plate' => $spotData['plate'] ?? '',
                'cales' => $spotData['cales'] ?? false,
                'remorque' => $spotData['remorque'] ?? false,
                'sale' => $spotData['sale'] ?? false,
                'updatedAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ];
        }

        $this->saveData($data);

        // Sauvegarder la plaque dans l'historique pour l'autocomplétion
        $savedPlate = $data[$parking][$spotId]['plate'] ?? '';
        if ($savedPlate !== '') {
            $this->plateHistoryRepo->upsert($savedPlate);
        }

        return $data;
    }

    /**
     * Efface toutes les données
     */
    public function clearAll(): array
    {
        $data = $this->getEmptyData();
        $this->saveData($data);
        return $data;
    }

    /**
     * Récupère les statistiques
     */
    public function getStats(): array
    {
        $data = $this->getData();

        $stats = [
            'total' => 0,
            'cales' => 0,
            'remorques' => 0,
            'sales' => 0,
            'p1' => ['filled' => 0, 'total' => 94],
            'p2' => ['filled' => 0, 'total' => 78],
            'frigo' => ['filled' => 0, 'total' => 18],
            'extra' => ['filled' => 0, 'total' => 46],
        ];

        foreach (['p1', 'p2', 'frigo', 'extra'] as $parking) {
            if (!isset($data[$parking])) continue;

            foreach ($data[$parking] as $spot) {
                if (!empty($spot['plate'])) {
                    $stats[$parking]['filled']++;
                    $stats['total']++;
                }
                if (!empty($spot['cales'])) $stats['cales'] += 2;
                if (!empty($spot['remorque'])) $stats['remorques']++;
                if (!empty($spot['sale'])) $stats['sales']++;
            }
        }

        return $stats;
    }

    /**
     * Structure de données vide
     */
    private function getEmptyData(): array
    {
        return [
            'p1' => [],
            'p2' => [],
            'frigo' => [],
            'extra' => [],
        ];
    }
}
