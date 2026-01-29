<?php

namespace App\Controller\Api;

use App\Service\AlertNotifierInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class InactivityAlertApiController extends AbstractController
{
    #[Route('/inactivity-alert', name: 'api_inactivity_alert', methods: ['POST'])]
    public function sendAlert(AlertNotifierInterface $notifier): JsonResponse
    {
        $user = $this->getUser();
        $name = trim(($user->getPrenom() ?? '') . ' ' . ($user->getNom() ?? ''));

        $notifier->notify(
            sprintf(
                'Déconnexion pour inactivité de %s — aucune réponse au modal d\'alerte',
                $name ?: $user->getEmail()
            )
        );

        return $this->json(['ok' => true]);
    }
}
