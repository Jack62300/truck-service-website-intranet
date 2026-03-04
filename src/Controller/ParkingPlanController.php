<?php

namespace App\Controller;

use App\Repository\PlateHistoryRepository;
use App\Service\ParkingStorageService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/parking')]
#[IsGranted('ROLE_USER')]
class ParkingPlanController extends AbstractController
{
    public function __construct(
        private ParkingStorageService $parkingStorage
    ) {
    }

    /**
     * Page principale du plan parking
     */
    #[Route('', name: 'parking_plan', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('parking/plan.html.twig', [
            'data' => $this->parkingStorage->getData(),
            'stats' => $this->parkingStorage->getStats(),
        ]);
    }

    /**
     * API: Récupère toutes les données
     */
    #[Route('/api/data', name: 'parking_api_data', methods: ['GET'])]
    public function apiGetData(): JsonResponse
    {
        return $this->json([
            'success' => true,
            'data' => $this->parkingStorage->getData(),
            'stats' => $this->parkingStorage->getStats(),
        ]);
    }

    /**
     * API: Met à jour une place
     */
    #[Route('/api/spot', name: 'parking_api_update_spot', methods: ['POST'])]
    public function apiUpdateSpot(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!isset($payload['parking']) || !isset($payload['spotId'])) {
            return $this->json([
                'success' => false,
                'message' => 'Paramètres manquants (parking, spotId)',
            ], Response::HTTP_BAD_REQUEST);
        }

        $parking = $payload['parking'];
        $spotId = $payload['spotId'];
        $spotData = $payload['data'] ?? null;

        // Valider le parking
        if (!in_array($parking, ['p1', 'p2', 'frigo', 'extra'])) {
            return $this->json([
                'success' => false,
                'message' => 'Parking invalide',
            ], Response::HTTP_BAD_REQUEST);
        }

        $data = $this->parkingStorage->updateSpot($parking, $spotId, $spotData, $this->getUser());

        return $this->json([
            'success' => true,
            'data' => $data,
            'stats' => $this->parkingStorage->getStats(),
        ]);
    }

    /**
     * API: Efface toutes les données
     */
    #[Route('/api/clear', name: 'parking_api_clear', methods: ['POST'])]
    public function apiClearAll(): JsonResponse
    {
        $data = $this->parkingStorage->clearAll();

        return $this->json([
            'success' => true,
            'data' => $data,
            'stats' => $this->parkingStorage->getStats(),
        ]);
    }

    /**
     * API: Récupère les statistiques
     */
    #[Route('/api/stats', name: 'parking_api_stats', methods: ['GET'])]
    public function apiGetStats(): JsonResponse
    {
        return $this->json([
            'success' => true,
            'stats' => $this->parkingStorage->getStats(),
        ]);
    }

    /**
     * API: Sauvegarde complète (sync depuis le client)
     */
    #[Route('/api/sync', name: 'parking_api_sync', methods: ['POST'])]
    public function apiSync(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!isset($payload['data'])) {
            return $this->json([
                'success' => false,
                'message' => 'Données manquantes',
            ], Response::HTTP_BAD_REQUEST);
        }

        $this->parkingStorage->saveData($payload['data']);

        return $this->json([
            'success' => true,
            'stats' => $this->parkingStorage->getStats(),
        ]);
    }

    /**
     * API: Suggestions de plaques d'immatriculation (autocomplétion)
     */
    #[Route('/api/plates', name: 'parking_api_plates', methods: ['GET'])]
    public function apiPlates(Request $request, PlateHistoryRepository $plateHistoryRepo): JsonResponse
    {
        $query = $request->query->getString('q', '');

        if (mb_strlen($query) < 1) {
            return $this->json([]);
        }

        $results = $plateHistoryRepo->searchByPrefix($query, 8);

        $plates = array_map(fn($ph) => $ph->getPlate(), $results);

        return $this->json($plates);
    }
}
