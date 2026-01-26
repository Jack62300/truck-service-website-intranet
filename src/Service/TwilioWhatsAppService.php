<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Twilio\Rest\Client;

/**
 * Service pour envoyer des messages WhatsApp via Twilio
 */
class TwilioWhatsAppService
{
    private ?Client $client = null;
    private bool $enabled;

    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
        private readonly string $fromNumber,
        private readonly array $emergencyRecipients,
        private readonly LoggerInterface $logger,
    ) {
        $this->enabled = !empty($accountSid) && !empty($authToken) && !empty($fromNumber);
    }

    /**
     * Initialise le client Twilio (lazy loading)
     */
    private function getClient(): ?Client
    {
        if (!$this->enabled) {
            return null;
        }

        if ($this->client === null) {
            try {
                $this->client = new Client($this->accountSid, $this->authToken);
            } catch (\Exception $e) {
                $this->logger->error('Erreur initialisation Twilio: ' . $e->getMessage());
                return null;
            }
        }

        return $this->client;
    }

    /**
     * Envoie un message WhatsApp à un numéro
     */
    public function sendMessage(string $to, string $message): bool
    {
        $client = $this->getClient();
        if (!$client) {
            $this->logger->warning('Twilio WhatsApp non configuré, message non envoyé');
            return false;
        }

        try {
            // Format le numéro pour WhatsApp
            $whatsappTo = $this->formatWhatsAppNumber($to);
            $whatsappFrom = $this->formatWhatsAppNumber($this->fromNumber);

            $client->messages->create(
                $whatsappTo,
                [
                    'from' => $whatsappFrom,
                    'body' => $message,
                ]
            );

            $this->logger->info('Message WhatsApp envoyé', [
                'to' => $whatsappTo,
                'message_length' => strlen($message),
            ]);

            return true;
        } catch (\Exception $e) {
            $this->logger->error('Erreur envoi WhatsApp: ' . $e->getMessage(), [
                'to' => $to,
            ]);
            return false;
        }
    }

    /**
     * Envoie une alerte d'urgence à tous les destinataires configurés
     */
    public function sendEmergencyAlert(
        string $zoneName,
        ?float $latitude = null,
        ?float $longitude = null,
        ?int $accuracy = null,
        ?\DateTimeInterface $createdAt = null
    ): int {
        if (empty($this->emergencyRecipients)) {
            $this->logger->warning('Aucun destinataire WhatsApp configuré pour les alertes');
            return 0;
        }

        $createdAt = $createdAt ?? new \DateTimeImmutable();

        // Construire le message
        $message = $this->buildEmergencyMessage($zoneName, $latitude, $longitude, $accuracy, $createdAt);

        $successCount = 0;
        foreach ($this->emergencyRecipients as $recipient) {
            $recipient = trim($recipient);
            if (empty($recipient)) {
                continue;
            }

            if ($this->sendMessage($recipient, $message)) {
                $successCount++;
            }

            // Petit délai entre les messages pour éviter le rate limiting
            usleep(100000); // 100ms
        }

        $this->logger->info('Alertes WhatsApp envoyées', [
            'zone' => $zoneName,
            'total_recipients' => count($this->emergencyRecipients),
            'success_count' => $successCount,
        ]);

        return $successCount;
    }

    /**
     * Construit le message d'alerte d'urgence
     */
    private function buildEmergencyMessage(
        string $zoneName,
        ?float $latitude,
        ?float $longitude,
        ?int $accuracy,
        \DateTimeInterface $createdAt
    ): string {
        $lines = [
            '🚨 *ALERTE URGENCE* 🚨',
            '',
            "📍 *Zone:* {$zoneName}",
            "🕐 *Heure:* " . $createdAt->format('d/m/Y H:i:s'),
        ];

        if ($latitude !== null && $longitude !== null) {
            $lines[] = '';
            $lines[] = '📌 *Position GPS:*';
            $lines[] = "Lat: {$latitude}";
            $lines[] = "Lon: {$longitude}";
            if ($accuracy !== null) {
                $lines[] = "Précision: ±{$accuracy}m";
            }
            $lines[] = '';
            $lines[] = "🗺️ *Google Maps:*";
            $lines[] = "https://www.google.com/maps?q={$latitude},{$longitude}";
        } else {
            $lines[] = '';
            $lines[] = '⚠️ _Position GPS non disponible_';
        }

        $lines[] = '';
        $lines[] = '👉 _Intervention immédiate requise_';

        return implode("\n", $lines);
    }

    /**
     * Formate un numéro pour WhatsApp (ajoute le préfixe whatsapp: si nécessaire)
     */
    private function formatWhatsAppNumber(string $number): string
    {
        $number = trim($number);

        // Si déjà au format whatsapp:, retourner tel quel
        if (str_starts_with($number, 'whatsapp:')) {
            return $number;
        }

        // Nettoyer le numéro (garder + et chiffres)
        $number = preg_replace('/[^+0-9]/', '', $number);

        // Ajouter le préfixe whatsapp:
        return 'whatsapp:' . $number;
    }

    /**
     * Vérifie si le service est configuré et fonctionnel
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Retourne le nombre de destinataires configurés
     */
    public function getRecipientCount(): int
    {
        return count(array_filter($this->emergencyRecipients, fn($r) => !empty(trim($r))));
    }
}
