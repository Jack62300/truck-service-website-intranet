<?php

namespace App\Controller\Api;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AuthController extends AbstractController
{
    /**
     * json_login intercepts POST with Content-Type: application/json
     * and handles authentication before this controller is reached.
     * This method is only called if json_login did NOT handle the request
     * (e.g. wrong Content-Type, or method changed by redirect).
     */
    #[Route('/api/login', name: 'api_login', methods: ['POST', 'GET'])]
    public function login(Request $request): JsonResponse
    {
        if ($request->getMethod() === 'GET') {
            return $this->json([
                'error' => 'Method Not Allowed',
                'message' => 'Use POST with Content-Type: application/json. If you are being redirected from HTTP to HTTPS, make sure your base URL uses https://.',
            ], 405);
        }

        return $this->json([
            'error' => 'Invalid request format',
            'message' => 'Content-Type must be application/json',
            'received_content_type' => $request->headers->get('Content-Type'),
        ], 400);
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'prenom' => $user->getPrenom(),
            'nom' => $user->getNom(),
            'matricule' => $user->getMatricule(),
            'roles' => $user->getRoles(),
            'permissions' => $user->getPermissions(),
        ]);
    }
}
