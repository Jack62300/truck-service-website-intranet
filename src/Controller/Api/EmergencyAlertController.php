<?php

namespace App\Controller\Api;

use App\Entity\DeviceToken;
use App\Service\FcmService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/emergency')]
class EmergencyAlertController extends AbstractController
{
    public function __construct(
        private readonly FcmService $fcmService,
        private readonly EntityManagerInterface $em,
    ) {}

    #[Route('/alert', name: 'api_emergency_alert', methods: ['POST'])]
    public function sendAlert(Request $request): JsonResponse
    {
        if (!$this->isTokenValid($request)) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!$data || !isset($data['title'], $data['message'], $data['latitude'], $data['longitude'])) {
            return new JsonResponse([
                'error' => 'Champs requis : title, message, latitude, longitude',
            ], 400);
        }

        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return new JsonResponse(['error' => 'Coordonnées GPS invalides'], 400);
        }

        $tokens = $this->em->getRepository(DeviceToken::class)->findAll();

        if (empty($tokens)) {
            return new JsonResponse(['warning' => 'Aucun appareil enregistré'], 200);
        }

        $fcmTokens = array_map(fn(DeviceToken $t) => $t->getFcmToken(), $tokens);

        $result = $this->fcmService->sendEmergencyAlert(
            $fcmTokens,
            $data['title'],
            $data['message'],
            $latitude,
            $longitude,
            $data['severity'] ?? 'high'
        );

        return new JsonResponse([
            'success' => true,
            'devices_notified' => count($fcmTokens),
            'results' => $result,
        ]);
    }

    #[Route('/register-device', name: 'api_emergency_register', methods: ['POST'])]
    public function registerDevice(Request $request): JsonResponse
    {
        if (!$this->isTokenValid($request)) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!$data || !isset($data['fcm_token'])) {
            return new JsonResponse(['error' => 'Champ requis : fcm_token'], 400);
        }

        $existing = $this->em->getRepository(DeviceToken::class)
            ->findOneBy(['fcmToken' => $data['fcm_token']]);

        if ($existing) {
            $existing->setDeviceName($data['device_name'] ?? $existing->getDeviceName());
            $existing->setUpdatedAt(new \DateTimeImmutable());
        } else {
            $deviceToken = new DeviceToken();
            $deviceToken->setFcmToken($data['fcm_token']);
            $deviceToken->setDeviceName($data['device_name'] ?? 'Unknown');
            $this->em->persist($deviceToken);
        }

        $this->em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/unregister-device', name: 'api_emergency_unregister', methods: ['DELETE'])]
    public function unregisterDevice(Request $request): JsonResponse
    {
        if (!$this->isTokenValid($request)) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $data = json_decode($request->getContent(), true);

        if (!$data || !isset($data['fcm_token'])) {
            return new JsonResponse(['error' => 'Champ requis : fcm_token'], 400);
        }

        $existing = $this->em->getRepository(DeviceToken::class)
            ->findOneBy(['fcmToken' => $data['fcm_token']]);

        if ($existing) {
            $this->em->remove($existing);
            $this->em->flush();
        }

        return new JsonResponse(['success' => true]);
    }

    #[Route('/devices', name: 'api_emergency_devices', methods: ['GET'])]
    public function listDevices(Request $request): JsonResponse
    {
        if (!$this->isTokenValid($request)) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $tokens = $this->em->getRepository(DeviceToken::class)->findAll();

        $devices = array_map(fn(DeviceToken $t) => [
            'id' => $t->getId(),
            'device_name' => $t->getDeviceName(),
            'registered_at' => $t->getCreatedAt()->format('Y-m-d H:i:s'),
        ], $tokens);

        return new JsonResponse(['devices' => $devices, 'count' => count($devices)]);
    }

    private function isTokenValid(Request $request): bool
    {
        $authHeader = $request->headers->get('Authorization', '');
        $expectedToken = $this->getParameter('app.emergency_api_token');

        return $authHeader === 'Bearer ' . $expectedToken;
    }
}
