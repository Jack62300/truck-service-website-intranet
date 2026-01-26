<?php

namespace App\Controller\Admin;

use App\Entity\PushSubscription;
use App\Repository\PushSubscriptionRepository;
use App\Service\FirebasePushService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/push')]
class PushSubscriptionController extends AbstractController
{
    #[Route('/subscribe', name: 'admin_push_subscribe', methods: ['POST'])]
    public function subscribe(
        Request $request,
        PushSubscriptionRepository $repo,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (empty($data['token'])) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Token FCM manquant',
            ], Response::HTTP_BAD_REQUEST);
        }

        $token = $data['token'];
        $endpoint = $data['endpoint'] ?? $token;

        // Vérifier si déjà enregistré
        $existing = $repo->findByFcmToken($token);
        if ($existing) {
            $existing->touch();
            $em->flush();

            return new JsonResponse([
                'success' => true,
                'message' => 'Souscription déjà active',
                'id' => $existing->getId(),
            ]);
        }

        // Créer nouvelle souscription
        $subscription = new PushSubscription();
        $subscription->setEndpoint($endpoint);
        $subscription->setFcmToken($token);
        $subscription->setUserAgent($request->headers->get('User-Agent'));

        // Détecter le type d'appareil
        $userAgent = strtolower($request->headers->get('User-Agent', ''));
        if (str_contains($userAgent, 'mobile') || str_contains($userAgent, 'android') || str_contains($userAgent, 'iphone')) {
            $subscription->setDeviceType('mobile');
        } else {
            $subscription->setDeviceType('desktop');
        }

        // Associer à l'utilisateur connecté si disponible
        $user = $this->getUser();
        if ($user) {
            $subscription->setUser($user);
        }

        $em->persist($subscription);
        $em->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Souscription enregistrée',
            'id' => $subscription->getId(),
        ]);
    }

    #[Route('/unsubscribe', name: 'admin_push_unsubscribe', methods: ['POST'])]
    public function unsubscribe(
        Request $request,
        PushSubscriptionRepository $repo,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (empty($data['token'])) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Token FCM manquant',
            ], Response::HTTP_BAD_REQUEST);
        }

        $subscription = $repo->findByFcmToken($data['token']);
        if ($subscription) {
            $subscription->setIsActive(false);
            $em->flush();
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Souscription désactivée',
        ]);
    }

    #[Route('/status', name: 'admin_push_status', methods: ['GET'])]
    public function status(
        FirebasePushService $fcmService,
        PushSubscriptionRepository $repo
    ): JsonResponse {
        return new JsonResponse([
            'success' => true,
            'fcm_enabled' => $fcmService->isEnabled(),
            'subscriber_count' => $fcmService->getActiveSubscriberCount(),
        ]);
    }

    #[Route('/config', name: 'admin_push_config', methods: ['GET'])]
    public function config(
        #[Autowire('%env(default::FIREBASE_VAPID_PUBLIC_KEY)%')] string $vapidPublicKey,
        #[Autowire('%env(default::FIREBASE_SENDER_ID)%')] string $senderId,
        #[Autowire('%env(default::FIREBASE_API_KEY)%')] string $apiKey,
        #[Autowire('%env(default::FIREBASE_PROJECT_ID)%')] string $projectId,
        #[Autowire('%env(default::FIREBASE_APP_ID)%')] string $appId,
    ): JsonResponse {
        return new JsonResponse([
            'success' => !empty($senderId),
            'vapidPublicKey' => $vapidPublicKey,
            'senderId' => $senderId,
            'apiKey' => $apiKey,
            'projectId' => $projectId,
            'appId' => $appId,
        ]);
    }

    #[Route('/test', name: 'admin_push_test', methods: ['POST'])]
    public function test(
        Request $request,
        FirebasePushService $fcmService
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (empty($data['token'])) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Token FCM manquant',
            ], Response::HTTP_BAD_REQUEST);
        }

        $success = $fcmService->sendToToken(
            $data['token'],
            '🔔 Test Notification',
            'Les notifications push fonctionnent correctement !',
            ['test' => true, 'url' => '/admin']
        );

        return new JsonResponse([
            'success' => $success,
            'message' => $success ? 'Notification de test envoyée' : 'Échec de l\'envoi',
        ]);
    }
}
