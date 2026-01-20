<?php

namespace App\Controller\Admin;

use App\Repository\PanicAlertRepository;
use App\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/sos')]
#[IsGranted(Permission::SOS_VIEW_ALERTS)]
class PanicPollingController extends AbstractController
{
    #[Route('/poll', name: 'admin_panic_poll', methods: ['GET'])]
    public function poll(PanicAlertRepository $repo): JsonResponse
    {
        $alerts = $repo->findActive();

        if (!$alerts) {
            return new JsonResponse(['new' => false]);
        }

        $latest = $alerts[0];

        return new JsonResponse([
            'new' => true,
            'id' => $latest->getId(),
            'agent' => $latest->getAgentFullName(),
            'time' => $latest->getCreatedAt()->format('H:i:s'),
            'message' => $latest->getMessage(),
        ]);
    }
}
