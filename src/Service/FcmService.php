<?php

namespace App\Service;

use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\ApnsConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FcmService
{
    private Messaging $messaging;

    public function __construct(string $firebaseCredentialsPath)
    {
        if (!file_exists($firebaseCredentialsPath)) {
            throw new \RuntimeException(
                "Fichier credentials Firebase introuvable : $firebaseCredentialsPath"
            );
        }

        $factory = (new Factory())->withServiceAccount($firebaseCredentialsPath);
        $this->messaging = $factory->createMessaging();
    }

    /**
     * Envoie une alerte d'urgence à tous les appareils enregistrés.
     *
     * @param string[] $tokens Liste des tokens FCM
     * @return array Résultats d'envoi par appareil
     */
    public function sendEmergencyAlert(
        array $tokens,
        string $title,
        string $body,
        float $latitude,
        float $longitude,
        string $severity = 'high',
    ): array {
        if (empty($tokens)) {
            return [];
        }

        $alertData = [
            'type' => 'emergency_alert',
            'title' => $title,
            'body' => $body,
            'latitude' => (string) $latitude,
            'longitude' => (string) $longitude,
            'severity' => $severity,
            'timestamp' => (string) time(),
            'alert_id' => bin2hex(random_bytes(8)),
        ];

        $results = [];

        foreach ($tokens as $token) {
            try {
                $tokenMessage = CloudMessage::withTarget('token', $token)
                    ->withNotification(Notification::create('🚨 ' . $title, $body))
                    ->withData($alertData)
                    ->withAndroidConfig(
                        AndroidConfig::fromArray([
                            'priority' => 'high',
                            'ttl' => '0s',
                            'notification' => [
                                'channel_id' => 'emergency_alerts',
                                'sound' => 'emergency_siren',
                                'default_vibrate_timings' => true,
                                'notification_priority' => 'PRIORITY_MAX',
                                'visibility' => 'PUBLIC',
                            ],
                        ])
                    )
                    ->withApnsConfig(
                        ApnsConfig::fromArray([
                            'headers' => [
                                'apns-priority' => '10',
                                'apns-push-type' => 'alert',
                            ],
                            'payload' => [
                                'aps' => [
                                    'alert' => [
                                        'title' => '🚨 ' . $title,
                                        'body' => $body,
                                    ],
                                    'sound' => 'emergency_siren.caf',
                                    'badge' => 1,
                                    'content-available' => 1,
                                ],
                            ],
                        ])
                    );

                $this->messaging->send($tokenMessage);
                $results[] = [
                    'target' => $this->maskToken($token),
                    'status' => 'sent',
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'target' => $this->maskToken($token),
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    private function maskToken(string $token): string
    {
        return substr($token, 0, 10) . '...' . substr($token, -4);
    }
}
