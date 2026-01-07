<?php

namespace App\Controller;

use App\Entity\InternalAlert;
use App\Entity\User;
use App\Service\AlertNotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/alerts')]
class AlertController extends AbstractController
{
    public function __construct(
        private AlertNotificationService $alertService
    ) {}

    /**
     * Page principale des alertes
     */
    #[Route('', name: 'app_alerts_index')]
    public function index(): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        // Récupérer toutes les alertes récentes (50 dernières)
        $alerts = $this->alertService->getRecentAlerts(50, $user);

        // Statistiques
        $unreadCount = $this->alertService->countUnread($user);
        $criticalAlerts = $this->alertService->getCriticalAlerts($user);

        return $this->render('alerts/index.html.twig', [
            'alerts' => $alerts,
            'unreadCount' => $unreadCount,
            'criticalAlerts' => $criticalAlerts,
        ]);
    }

    /**
     * API: Récupérer les alertes non lues
     */
    #[Route('/api/unread', name: 'app_alerts_api_unread')]
    public function apiUnread(): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $alerts = $this->alertService->getUnreadAlerts($user);
        $count = count($alerts);

        $data = array_map(fn(InternalAlert $alert) => [
            'id' => $alert->getId(),
            'type' => $alert->getType(),
            'typeLabel' => $alert->getTypeLabel(),
            'priority' => $alert->getPriority(),
            'priorityLabel' => $alert->getPriorityLabel(),
            'title' => $alert->getTitle(),
            'message' => $alert->getMessage(),
            'createdAt' => $alert->getCreatedAt()->format('c'),
            'timeAgo' => $alert->getTimeAgo(),
            'actionUrl' => $alert->getActionUrl(),
        ], $alerts);

        return new JsonResponse([
            'count' => $count,
            'alerts' => $data,
        ]);
    }

    /**
     * API: Marquer une alerte comme lue
     */
    #[Route('/api/{id}/mark-read', name: 'app_alerts_api_mark_read', methods: ['POST'])]
    public function apiMarkRead(InternalAlert $alert): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        // Vérifier que l'alerte est pour cet utilisateur ou globale
        if ($alert->getTargetUser() && $alert->getTargetUser()->getId() !== $user->getId()) {
            return new JsonResponse(['error' => 'Forbidden'], 403);
        }

        $this->alertService->markAsRead($alert);

        return new JsonResponse([
            'success' => true,
            'message' => 'Alerte marquée comme lue',
        ]);
    }

    /**
     * API: Marquer toutes les alertes comme lues
     */
    #[Route('/api/mark-all-read', name: 'app_alerts_api_mark_all_read', methods: ['POST'])]
    public function apiMarkAllRead(): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $count = $this->alertService->markAllAsRead($user);

        return new JsonResponse([
            'success' => true,
            'message' => sprintf('%d alerte(s) marquée(s) comme lue(s)', $count),
            'count' => $count,
        ]);
    }

    /**
     * API: Compter les alertes non lues (pour le badge dans la navbar)
     */
    #[Route('/api/count', name: 'app_alerts_api_count')]
    public function apiCount(): JsonResponse
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            return new JsonResponse(['count' => 0]);
        }

        $count = $this->alertService->countUnread($user);

        return new JsonResponse([
            'count' => $count,
        ]);
    }

    /**
     * Voir le détail d'une alerte
     */
    #[Route('/{id}', name: 'app_alerts_show')]
    public function show(InternalAlert $alert): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        // Vérifier que l'alerte est pour cet utilisateur ou globale
        if ($alert->getTargetUser() && $alert->getTargetUser()->getId() !== $user->getId()) {
            throw new AccessDeniedException();
        }

        // Marquer comme lue si pas déjà lue
        if (!$alert->isRead()) {
            $this->alertService->markAsRead($alert);
        }

        return $this->render('alerts/show.html.twig', [
            'alert' => $alert,
        ]);
    }
}
