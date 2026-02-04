<?php

namespace App\Controller;

use App\Service\ChockService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/chock-loans')]
#[IsGranted('ROLE_USER')]
class ChockLoanController extends AbstractController
{
    public function __construct(
        private ChockService $chockService
    ) {
    }

    /**
     * Liste des prêts de calles avec historique
     */
    #[Route('', name: 'chock_loan_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $statusFilter = $request->query->get('status');

        // Valider le filtre de statut
        if ($statusFilter !== null && !in_array($statusFilter, ['loaned', 'returned'])) {
            $statusFilter = null;
        }

        $history = $this->chockService->getHistory($page, 50, $statusFilter);
        $stats = $this->chockService->getStats();
        $activeLoans = $this->chockService->getActiveLoans();
        $consumable = $this->chockService->findChockConsumable();

        return $this->render('chock_loan/index.html.twig', [
            'history' => $history,
            'stats' => $stats,
            'activeLoans' => $activeLoans,
            'consumable' => $consumable,
            'currentFilter' => $statusFilter,
        ]);
    }

    /**
     * Recherche par plaque
     */
    #[Route('/search', name: 'chock_loan_search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $plate = trim($request->query->get('plate', ''));

        if (empty($plate)) {
            return $this->redirectToRoute('chock_loan_index');
        }

        $loans = $this->chockService->searchByPlate($plate);
        $stats = $this->chockService->getStats();

        return $this->render('chock_loan/search.html.twig', [
            'loans' => $loans,
            'searchPlate' => $plate,
            'stats' => $stats,
        ]);
    }

    /**
     * API: Retourner un prêt manuellement
     */
    #[Route('/{id}/return', name: 'chock_loan_return', methods: ['POST'])]
    public function returnLoan(int $id, Request $request): JsonResponse
    {
        // Vérifier le token CSRF
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('return_chock_' . $id, $token)) {
            return $this->json([
                'success' => false,
                'message' => 'Token CSRF invalide',
            ], Response::HTTP_FORBIDDEN);
        }

        $loan = $this->chockService->returnLoanById($id, $this->getUser());

        if (!$loan) {
            return $this->json([
                'success' => false,
                'message' => 'Prêt non trouvé ou déjà retourné',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'message' => 'Calles retournées avec succès',
            'loan' => [
                'id' => $loan->getId(),
                'plate' => $loan->getPlate(),
                'spotLabel' => $loan->getSpotLabel(),
                'returnedAt' => $loan->getReturnedAt()->format('d/m/Y H:i'),
            ],
        ]);
    }

    /**
     * API: Statistiques en temps réel
     */
    #[Route('/api/stats', name: 'chock_loan_api_stats', methods: ['GET'])]
    public function apiStats(): JsonResponse
    {
        $stats = $this->chockService->getStats();
        $consumable = $this->chockService->findChockConsumable();

        return $this->json([
            'success' => true,
            'stats' => $stats,
            'consumableStock' => $consumable ? (float) $consumable->getCurrentStock() : 0,
        ]);
    }

    /**
     * API: Changer la plaque d'un prêt actif
     */
    #[Route('/{id}/change-plate', name: 'chock_loan_change_plate', methods: ['POST'])]
    public function changePlate(int $id, Request $request): JsonResponse
    {
        // Vérifier le token CSRF
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('change_plate_' . $id, $token)) {
            return $this->json([
                'success' => false,
                'message' => 'Token CSRF invalide',
            ], Response::HTTP_FORBIDDEN);
        }

        $newPlate = $request->request->get('plate', '');
        if (empty(trim($newPlate))) {
            return $this->json([
                'success' => false,
                'message' => 'La plaque est requise',
            ], Response::HTTP_BAD_REQUEST);
        }

        $loan = $this->chockService->changePlate($id, $newPlate, $this->getUser());

        if (!$loan) {
            return $this->json([
                'success' => false,
                'message' => 'Prêt non trouvé ou déjà retourné',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'message' => 'Plaque modifiée avec succès',
            'loan' => [
                'id' => $loan->getId(),
                'plate' => $loan->getPlate(),
                'spotLabel' => $loan->getSpotLabel(),
            ],
        ]);
    }
}
