<?php

namespace App\Controller\Api;

use App\Repository\CheckpointRepository;
use App\Service\QrCodeGeneratorService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/patrol')]
class PatrolCheckpointApiController extends AbstractController
{
    #[Route('/checkpoint/validate/{token}', name: 'api_patrol_checkpoint_validate', methods: ['GET', 'POST'])]
    public function validateCheckpoint(
        string $token,
        QrCodeGeneratorService $qrGenerator,
        CheckpointRepository $checkpointRepo,
        Request $request
    ): Response {
        // Valider le token
        $payload = $qrGenerator->validateToken($token);

        if ($payload === null) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Token invalide ou expiré',
            ], Response::HTTP_BAD_REQUEST);
        }

        // Récupérer le checkpoint
        $checkpoint = $checkpointRepo->find($payload['checkpoint_id']);

        if ($checkpoint === null) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Checkpoint introuvable',
            ], Response::HTTP_NOT_FOUND);
        }

        // TODO: Ici, vous pourrez ajouter la logique pour :
        // - Enregistrer le scan du checkpoint (CheckpointScan entity)
        // - Vérifier que l'agent est bien dans une ronde active
        // - Vérifier l'ordre des checkpoints
        // - Enregistrer la localisation GPS
        // - etc.

        return new JsonResponse([
            'success' => true,
            'checkpoint' => [
                'id' => $checkpoint->getId(),
                'identifier' => $checkpoint->getIdentifier(),
                'label' => $checkpoint->getLabel(),
                'type' => $checkpoint->getType(),
                'instructions' => $checkpoint->getInstructions(),
            ],
            'message' => 'Checkpoint validé avec succès',
            'scanned_at' => (new \DateTime())->format('Y-m-d H:i:s'),
        ]);
    }
}
