<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;

/**
 * Service de stockage des données du parking en fichier JSON local.
 * N'utilise pas la base de données.
 */
class ParkingStorageService
{
    private string $storagePath;
    private Filesystem $filesystem;

    public function __construct(string $projectDir)
    {
        $this->storagePath = $projectDir . '/var/data/parking.json';
        $this->filesystem = new Filesystem();

        // Créer le dossier si nécessaire
        $dir = dirname($this->storagePath);
        if (!$this->filesystem->exists($dir)) {
            $this->filesystem->mkdir($dir, 0755);
        }
    }

    /**
     * Récupère toutes les données du parking
     */
    public function getData(): array
    {
        if (!$this->filesystem->exists($this->storagePath)) {
            return $this->getEmptyData();
        }

        $content = file_get_contents($this->storagePath);
        $data = json_decode($content, true);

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
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $this->filesystem->dumpFile($this->storagePath, $json);
    }

    /**
     * Met à jour une place spécifique
     */
    public function updateSpot(string $parking, string $spotId, ?array $spotData): array
    {
        $data = $this->getData();

        if ($spotData === null || (empty($spotData['plate']) && empty($spotData['sale']))) {
            // Supprimer la place si pas de données
            unset($data[$parking][$spotId]);
        } else {
            $data[$parking][$spotId] = [
                'plate' => $spotData['plate'] ?? '',
                'cales' => $spotData['cales'] ?? false,
                'remorque' => $spotData['remorque'] ?? false,
                'sale' => $spotData['sale'] ?? false,
                'updatedAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ];
        }

        $this->saveData($data);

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
                if (!empty($spot['cales'])) $stats['cales']++;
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
