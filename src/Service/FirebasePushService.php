<?php

namespace App\Service;

use App\Repository\PushSubscriptionRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service pour envoyer des notifications push via Firebase Cloud Messaging (FCM)
 */
class FirebasePushService
{
    private const FCM_URL = 'https://fcm.googleapis.com/fcm/send';

    private bool $enabled;

    public function __construct(
        private readonly string $serverKey,
        private readonly PushSubscriptionRepository $subscriptionRepo,
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
        $this->enabled = !empty($serverKey);
    }

    /**
     * Envoie une notification push à un token FCM spécifique
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        if (!$this->enabled) {
            $this->logger->warning('FCM non configuré, notification non envoyée');
            return false;
        }

        try {
            $payload = [
                'to' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'icon' => '/images/icons/emergency-icon.png',
                    'badge' => '/images/icons/badge-icon.png',
                    'sound' => 'default',
                    'click_action' => $data['url'] ?? '/',
                    'tag' => $data['tag'] ?? 'emergency-alert',
                    'requireInteraction' => true,
                    'vibrate' => [200, 100, 200, 100, 200],
                ],
                'data' => array_merge($data, [
                    'type' => 'emergency_qr',
                    'timestamp' => time(),
                ]),
                'priority' => 'high',
                'time_to_live' => 3600, // 1 heure
            ];

            $response = $this->httpClient->request('POST', self::FCM_URL, [
                'headers' => [
                    'Authorization' => 'key=' . $this->serverKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();
            $content = $response->toArray(false);

            if ($statusCode === 200 && isset($content['success']) && $content['success'] > 0) {
                $this->logger->info('Notification FCM envoyée', [
                    'token_prefix' => substr($token, 0, 20) . '...',
                    'title' => $title,
                ]);
                return true;
            }

            // Gérer les erreurs FCM
            if (isset($content['results'][0]['error'])) {
                $error = $content['results'][0]['error'];
                $this->logger->warning('Erreur FCM: ' . $error, ['token_prefix' => substr($token, 0, 20)]);

                // Si le token est invalide, le désactiver
                if (in_array($error, ['NotRegistered', 'InvalidRegistration'])) {
                    $this->deactivateToken($token);
                }
            }

            return false;
        } catch (\Exception $e) {
            $this->logger->error('Exception FCM: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Envoie une notification push à plusieurs tokens
     */
    public function sendToMultiple(array $tokens, string $title, string $body, array $data = []): int
    {
        if (!$this->enabled || empty($tokens)) {
            return 0;
        }

        // FCM limite à 1000 tokens par requête
        $chunks = array_chunk($tokens, 1000);
        $successCount = 0;

        foreach ($chunks as $chunk) {
            try {
                $payload = [
                    'registration_ids' => $chunk,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'icon' => '/images/icons/emergency-icon.png',
                        'sound' => 'default',
                        'click_action' => $data['url'] ?? '/',
                        'tag' => $data['tag'] ?? 'emergency-alert',
                        'requireInteraction' => true,
                    ],
                    'data' => array_merge($data, [
                        'type' => 'emergency_qr',
                        'timestamp' => time(),
                    ]),
                    'priority' => 'high',
                ];

                $response = $this->httpClient->request('POST', self::FCM_URL, [
                    'headers' => [
                        'Authorization' => 'key=' . $this->serverKey,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => $payload,
                ]);

                $content = $response->toArray(false);

                if (isset($content['success'])) {
                    $successCount += $content['success'];
                }

                // Traiter les tokens invalides
                if (isset($content['results'])) {
                    foreach ($content['results'] as $index => $result) {
                        if (isset($result['error']) && in_array($result['error'], ['NotRegistered', 'InvalidRegistration'])) {
                            $this->deactivateToken($chunk[$index]);
                        }
                    }
                }
            } catch (\Exception $e) {
                $this->logger->error('Exception FCM batch: ' . $e->getMessage());
            }
        }

        return $successCount;
    }

    /**
     * Envoie une alerte d'urgence à tous les abonnés
     */
    public function sendEmergencyAlertToAll(
        string $zoneName,
        ?float $latitude = null,
        ?float $longitude = null,
        ?int $accuracy = null,
        int $alertId = 0
    ): int {
        $subscriptions = $this->subscriptionRepo->findAllActiveWithFcmToken();

        if (empty($subscriptions)) {
            $this->logger->info('Aucun abonné FCM pour l\'alerte d\'urgence');
            return 0;
        }

        $tokens = array_map(fn($s) => $s->getFcmToken(), $subscriptions);

        $title = '🚨 ALERTE URGENCE';
        $body = "Zone: {$zoneName}";

        if ($latitude !== null && $longitude !== null) {
            $body .= " - Position GPS disponible";
        }

        $data = [
            'alertId' => (string) $alertId,
            'zoneName' => $zoneName,
            'url' => '/admin/emergency-alerts',
            'tag' => 'emergency-alert-' . $alertId,
        ];

        if ($latitude !== null && $longitude !== null) {
            $data['latitude'] = (string) $latitude;
            $data['longitude'] = (string) $longitude;
            $data['accuracy'] = (string) ($accuracy ?? 0);
            $data['mapsUrl'] = "https://www.google.com/maps?q={$latitude},{$longitude}";
        }

        $successCount = $this->sendToMultiple($tokens, $title, $body, $data);

        $this->logger->info('Alertes FCM envoyées', [
            'zone' => $zoneName,
            'total_tokens' => count($tokens),
            'success_count' => $successCount,
        ]);

        // Mettre à jour lastUsedAt pour les souscriptions
        foreach ($subscriptions as $sub) {
            $sub->touch();
        }

        return $successCount;
    }

    /**
     * Désactive un token invalide
     */
    private function deactivateToken(string $token): void
    {
        $subscription = $this->subscriptionRepo->findByFcmToken($token);
        if ($subscription) {
            $subscription->setIsActive(false);
            $this->logger->info('Token FCM désactivé', ['token_prefix' => substr($token, 0, 20)]);
        }
    }

    /**
     * Vérifie si le service est configuré
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Retourne le nombre d'abonnés actifs
     */
    public function getActiveSubscriberCount(): int
    {
        return count($this->subscriptionRepo->findAllActiveWithFcmToken());
    }
}
