<?php

namespace App\Controller;

use App\Service\PanicAlertManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class PanicController extends AbstractController
{
    #[Route('/sos/panic', name: 'panic_trigger', methods: ['POST'])]
    public function trigger(PanicAlertManager $manager): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Utilisateur non authentifié',
            ], 401);
        }

        $alert = $manager->trigger($user);

        return new JsonResponse([
            'success' => true,
            'id' => $alert->getId(),
        ]);
    }
}
