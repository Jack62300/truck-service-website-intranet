<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service pour envoyer des alertes d'urgence via Discord Webhooks
 */
class DiscordWebhookService
{
    private bool $enabled;

    public function __construct(
        private readonly string $webhookUrl,
        private readonly string $sosRoleId,
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
        $this->enabled = !empty($webhookUrl);
    }

    /**
     * Envoie une alerte d'urgence sur Discord
     */
    public function sendEmergencyAlert(
        string $zoneName,
        ?float $latitude = null,
        ?float $longitude = null,
        ?int $accuracy = null,
        ?\DateTimeInterface $createdAt = null
    ): bool {
        if (!$this->enabled) {
            $this->logger->warning('Discord webhook non configuré');
            return false;
        }

        $createdAt = $createdAt ?? new \DateTimeImmutable();

        // Ping le rôle SOS si configuré
        $rolePing = !empty($this->sosRoleId) ? "<@&{$this->sosRoleId}>" : '@everyone';

        // Construire l'embed Discord
        $embed = [
            'title' => '🚨 ALERTE URGENCE 🚨',
            'description' => "**ATTENTION URGENCE SUR LE PARKING**\n**INTERVENTION IMMEDIATE REQUISE**",
            'color' => 16711680, // Rouge (#FF0000)
            'fields' => [
                [
                    'name' => '📍 Zone',
                    'value' => $zoneName,
                    'inline' => true,
                ],
                [
                    'name' => '🕐 Date/Heure',
                    'value' => $createdAt->format('d/m/Y H:i:s'),
                    'inline' => true,
                ],
            ],
            'footer' => [
                'text' => 'Système d\'alerte TWV',
            ],
            'timestamp' => $createdAt->format('c'),
        ];

        // Ajouter la position GPS si disponible
        if ($latitude !== null && $longitude !== null) {
            $mapsUrl = "https://www.google.com/maps?q={$latitude},{$longitude}";
            $osmUrl = "https://www.openstreetmap.org/?mlat={$latitude}&mlon={$longitude}&zoom=18";

            $embed['fields'][] = [
                'name' => '📌 Position GPS',
                'value' => "Lat: `{$latitude}`\nLon: `{$longitude}`" . ($accuracy ? "\nPrécision: ±{$accuracy}m" : ''),
                'inline' => false,
            ];

            $embed['fields'][] = [
                'name' => '🗺️ Voir sur la carte',
                'value' => "[Google Maps]({$mapsUrl}) | [OpenStreetMap]({$osmUrl})",
                'inline' => false,
            ];

            // Ajouter une image de carte statique (Google Static Maps ou autre)
            $staticMapUrl = "https://maps.googleapis.com/maps/api/staticmap?center={$latitude},{$longitude}&zoom=17&size=400x300&markers=color:red%7C{$latitude},{$longitude}&key=";
            // Note: nécessite une clé API Google Maps, sinon on utilise une alternative

            // Alternative gratuite avec OpenStreetMap
            $embed['image'] = [
                'url' => "https://staticmap.openstreetmap.de/staticmap.php?center={$latitude},{$longitude}&zoom=17&size=400x300&markers={$latitude},{$longitude},red-pushpin",
            ];
        } else {
            $embed['fields'][] = [
                'name' => '⚠️ Position GPS',
                'value' => '_Non disponible_',
                'inline' => false,
            ];
        }

        // Payload Discord
        $payload = [
            'content' => "{$rolePing} **ALERTE URGENCE - INTERVENTION IMMEDIATE**",
            'embeds' => [$embed],
            'username' => 'TWV Alerte Urgence',
            'avatar_url' => 'https://cdn-icons-png.flaticon.com/512/4201/4201973.png',
        ];

        try {
            $response = $this->httpClient->request('POST', $this->webhookUrl, [
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode >= 200 && $statusCode < 300) {
                $this->logger->info('Alerte Discord envoyée', [
                    'zone' => $zoneName,
                    'has_gps' => $latitude !== null,
                ]);
                return true;
            }

            $this->logger->error('Erreur Discord webhook', [
                'status' => $statusCode,
                'response' => $response->getContent(false),
            ]);
            return false;

        } catch (\Exception $e) {
            $this->logger->error('Exception Discord webhook: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Envoie un message simple sur Discord
     */
    public function sendMessage(string $content): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = $this->httpClient->request('POST', $this->webhookUrl, [
                'json' => [
                    'content' => $content,
                    'username' => 'TWV Bot',
                ],
            ]);

            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
        } catch (\Exception $e) {
            $this->logger->error('Erreur envoi Discord: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Vérifie si le service est configuré
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
