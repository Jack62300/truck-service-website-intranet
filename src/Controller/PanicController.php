<?php

namespace App\Controller;

use App\Security\Permission;
use App\Service\PanicAlertManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PanicController extends AbstractController
{
    #[Route('/sos/panic', name: 'panic_trigger', methods: ['POST'])]
    #[IsGranted(Permission::SOS_TRIGGER)]
    public function trigger(Request $request, PanicAlertManager $manager): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Utilisateur non authentifié',
            ], 401);
        }

        // Récupérer les données de géolocalisation du body JSON
        $data = json_decode($request->getContent(), true);

        // Validation CSRF
        $csrfToken = $data['_token'] ?? $request->headers->get('X-CSRF-TOKEN');
        if (!$this->isCsrfTokenValid('panic_trigger', $csrfToken)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Token CSRF invalide',
            ], 403);
        }

        // Validation des coordonnées GPS
        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;
        $accuracy = $data['accuracy'] ?? null;

        if ($latitude !== null && ($latitude < -90 || $latitude > 90)) {
            return new JsonResponse(['success' => false, 'message' => 'Latitude invalide'], 400);
        }
        if ($longitude !== null && ($longitude < -180 || $longitude > 180)) {
            return new JsonResponse(['success' => false, 'message' => 'Longitude invalide'], 400);
        }

        $alert = $manager->trigger($user, null, $latitude, $longitude, $accuracy);

        return new JsonResponse([
            'success' => true,
            'id' => $alert->getId(),
            'hasLocation' => $alert->hasLocation(),
        ]);
    }
}
