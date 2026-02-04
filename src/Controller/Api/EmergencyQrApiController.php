<?php

namespace App\Controller\Api;

use App\Repository\EmergencyQrCodeRepository;
use App\Service\EmergencyQrAlertManager;
use App\Service\EmergencyQrCodeService;
use App\Service\TranslationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/emergency')]
class EmergencyQrApiController extends AbstractController
{
    #[Route('/trigger/{token}', name: 'api_emergency_qr_trigger', methods: ['GET', 'POST'])]
    public function trigger(
        string $token,
        Request $request,
        EmergencyQrCodeService $qrService,
        EmergencyQrCodeRepository $qrCodeRepo,
        EmergencyQrAlertManager $alertManager,
        TranslationService $translationService,
        RateLimiterFactory $emergencyApiLimiter
    ): Response {
        // Rate limiting - protection contre les abus (basé sur IP + token)
        $limiter = $emergencyApiLimiter->create($request->getClientIp() . '_' . $token);
        if (false === $limiter->consume(1)->isAccepted()) {
            if ($request->isMethod('GET')) {
                return $this->render('emergency_qr/public/rate_limited.html.twig', [], new Response('', Response::HTTP_TOO_MANY_REQUESTS));
            }
            return new JsonResponse([
                'success' => false,
                'error' => 'Trop de requêtes. Veuillez patienter.',
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        // 1) Validate token
        $payload = $qrService->validateToken($token);

        if ($payload === null) {
            if ($request->isMethod('GET')) {
                return $this->render('emergency_qr/public/invalid_token.html.twig');
            }
            return new JsonResponse([
                'success' => false,
                'error' => 'Token invalide ou expiré',
            ], Response::HTTP_BAD_REQUEST);
        }

        // 2) Find QR code
        $qrCode = $qrCodeRepo->find($payload['emergency_qr_id']);

        if (!$qrCode || !$qrCode->isActive()) {
            if ($request->isMethod('GET')) {
                return $this->render('emergency_qr/public/qr_disabled.html.twig');
            }
            return new JsonResponse([
                'success' => false,
                'error' => 'QR Code désactivé ou introuvable',
            ], Response::HTTP_NOT_FOUND);
        }

        // 3) For GET requests, show the trigger page with geolocation
        if ($request->isMethod('GET')) {
            return $this->render('emergency_qr/public/trigger.html.twig', [
                'qrCode' => $qrCode,
                'token' => $token,
            ]);
        }

        // 4) For POST, trigger the alert
        $data = json_decode($request->getContent(), true) ?? [];

        $latitude = isset($data['latitude']) ? (string) $data['latitude'] : null;
        $longitude = isset($data['longitude']) ? (string) $data['longitude'] : null;
        $accuracy = isset($data['accuracy']) ? (int) $data['accuracy'] : null;
        $userAgent = $request->headers->get('User-Agent');

        // Validate GPS coordinates
        if ($latitude !== null) {
            $lat = (float) $latitude;
            if ($lat < -90 || $lat > 90) {
                return new JsonResponse(['success' => false, 'error' => 'Latitude invalide'], 400);
            }
        }
        if ($longitude !== null) {
            $lon = (float) $longitude;
            if ($lon < -180 || $lon > 180) {
                return new JsonResponse(['success' => false, 'error' => 'Longitude invalide'], 400);
            }
        }

        $reason = isset($data['reason']) ? trim((string) $data['reason']) : null;
        if ($reason === '') {
            $reason = null;
        }

        // Translate reason to French if needed
        $lang = isset($data['lang']) ? trim((string) $data['lang']) : 'fr';
        if ($reason !== null && $lang !== 'fr') {
            $reason = $translationService->translateToFrench($reason, $lang);
        }

        // 5) Create alert
        $alert = $alertManager->trigger($qrCode, $latitude, $longitude, $accuracy, $userAgent, $reason);

        return new JsonResponse([
            'success' => true,
            'id' => $alert->getId(),
            'message' => 'Alerte envoyée avec succès. Les secours ont été notifiés.',
            'hasLocation' => $alert->hasLocation(),
        ]);
    }
}
