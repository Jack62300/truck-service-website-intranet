<?php

namespace App\Controller\Admin;

use App\Entity\PanicAlertRead;
use App\Repository\PanicAlertReadRepository;
use App\Repository\PanicAlertRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/sos')]
#[IsGranted(Permission::SOS_VIEW_ALERTS)]
class PanicAlertApiController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PanicAlertRepository $panicRepo,
        private readonly PanicAlertReadRepository $readRepo,
    ) {}

    /**
     * API: Récupère les alertes SOS actives non lues pour l'utilisateur
     */
    #[Route('/api/unread', name: 'api_panic_alerts_unread', methods: ['GET'])]
    public function apiUnread(): JsonResponse
    {
        $user = $this->getUser();

        // Récupérer toutes les alertes actives
        $alerts = $this->panicRepo->findBy(['isActive' => true], ['createdAt' => 'DESC']);

        // Filtrer celles qui ne sont pas lues par l'utilisateur
        $unreadAlerts = [];
        foreach ($alerts as $alert) {
            if (!$alert->isReadBy($user)) {
                $data = [
                    'id' => $alert->getId(),
                    'type' => 'sos',
                    'triggeredBy' => [
                        'id' => $alert->getTriggeredBy()->getId(),
                        'prenom' => $alert->getTriggeredBy()->getPrenom(),
                        'nom' => $alert->getTriggeredBy()->getNom(),
                    ],
                    'message' => sprintf(
                        'ALERTE SOS déclenchée par %s',
                        $alert->getAgentFullName()
                    ),
                    'createdAt' => $alert->getCreatedAt()->format('Y-m-d H:i:s'),
                    'hasLocation' => $alert->hasLocation(),
                ];

                // Ajouter les données de géolocalisation si disponibles
                if ($alert->hasLocation()) {
                    $data['location'] = [
                        'latitude' => $alert->getLatitude(),
                        'longitude' => $alert->getLongitude(),
                        'accuracy' => $alert->getAccuracy(),
                    ];
                }

                $unreadAlerts[] = $data;
            }
        }

        return $this->json([
            'success' => true,
            'alerts' => $unreadAlerts,
        ]);
    }

    /**
     * API: Marquer une alerte SOS comme lue
     */
    #[Route('/api/{id}/mark-read', name: 'api_panic_alert_mark_read', methods: ['POST'])]
    public function apiMarkRead(int $id): JsonResponse
    {
        $user = $this->getUser();
        $alert = $this->panicRepo->find($id);

        if (!$alert) {
            return $this->json(['success' => false, 'error' => 'Alerte non trouvée'], 404);
        }

        // Vérifier si déjà lue
        if ($alert->isReadBy($user)) {
            return $this->json(['success' => true, 'message' => 'Déjà lue']);
        }

        $read = new PanicAlertRead();
        $read->setPanicAlert($alert);
        $read->setUser($user);

        $this->em->persist($read);
        $this->em->flush();

        return $this->json(['success' => true]);
    }
}
