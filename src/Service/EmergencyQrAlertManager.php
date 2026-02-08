<?php

namespace App\Service;

use App\Entity\DeviceToken;
use App\Entity\EmergencyQrAlert;
use App\Entity\EmergencyQrCode;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class EmergencyQrAlertManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MainLogManager $mainLogManager,
        private readonly HubInterface $hub,
        private readonly EmailNotificationService $emailNotificationService,
        private readonly UserRepository $userRepository,
        private readonly LoggerInterface $logger,
        private readonly FcmService $fcmService,
    ) {}

    public function trigger(
        EmergencyQrCode $qrCode,
        ?string $latitude = null,
        ?string $longitude = null,
        ?int $accuracy = null,
        ?string $userAgent = null,
        ?string $reason = null
    ): EmergencyQrAlert {
        // 1) Création alerte
        $alert = new EmergencyQrAlert();
        $alert->setQrCode($qrCode);

        if ($latitude !== null && $longitude !== null) {
            $alert->setLatitude($latitude);
            $alert->setLongitude($longitude);
            $alert->setAccuracy($accuracy);
        }

        if ($userAgent) {
            $alert->setUserAgent($userAgent);
        }

        if ($reason) {
            $alert->setReason($reason);
        }

        $this->em->persist($alert);

        // Update QR code last alert timestamp
        $qrCode->setLastAlertAt(new \DateTimeImmutable());

        $this->em->flush();

        // 2) Main courante (use system user)
        $systemUser = $this->getSystemUser();
        if ($systemUser) {
            $log = $this->mainLogManager->getOrCreateCurrentMainLog($systemUser);
            $this->mainLogManager->addEntry(
                $log,
                $systemUser,
                sprintf(
                    "ALERTE URGENCE (QR Code) - Zone: %s\nRaison: %s\nPosition GPS: %s",
                    $qrCode->getName(),
                    $alert->getReason() ?? 'Non spécifiée',
                    $alert->hasLocation()
                        ? sprintf('%s, %s (±%dm)', $alert->getLatitude(), $alert->getLongitude(), $alert->getAccuracy() ?? 0)
                        : 'Non disponible'
                ),
                true // isAutomatic
            );
        }

        // 3) Publier sur Mercure pour notifications en temps réel (live dashboard)
        $this->publishToMercure($alert);

        // 4) Envoyer email
        try {
            $this->sendEmergencyEmail($alert);
        } catch (\Exception $e) {
            $this->logger->error("Erreur email alerte urgence: " . $e->getMessage());
        }

        // 5) Envoyer notification push FCM
        try {
            $tokens = $this->em->getRepository(DeviceToken::class)->findAll();
            if (!empty($tokens)) {
                $fcmTokens = array_map(fn(DeviceToken $t) => $t->getFcmToken(), $tokens);
                $lat = $alert->hasLocation() ? (float) $alert->getLatitude() : 0.0;
                $lon = $alert->hasLocation() ? (float) $alert->getLongitude() : 0.0;

                $this->fcmService->sendEmergencyAlert(
                    $fcmTokens,
                    'ALERTE URGENCE - Zone: ' . $qrCode->getName(),
                    $reason ?? 'Alerte urgence déclenchée',
                    $lat,
                    $lon,
                    'critical'
                );
            }
        } catch (\Exception $e) {
            $this->logger->error('Erreur FCM alerte urgence: ' . $e->getMessage());
        }

        return $alert;
    }

    private function publishToMercure(EmergencyQrAlert $alert): void
    {
        try {
            $data = [
                'id' => $alert->getId(),
                'type' => 'emergency_qr',
                'zoneName' => $alert->getQrCode()->getName(),
                'message' => sprintf(
                    'ALERTE URGENCE - Zone: %s',
                    $alert->getQrCode()->getName()
                ),
                'reason' => $alert->getReason(),
                'createdAt' => $alert->getCreatedAt()->format('Y-m-d H:i:s'),
                'hasLocation' => $alert->hasLocation(),
            ];

            if ($alert->hasLocation()) {
                $data['location'] = [
                    'latitude' => $alert->getLatitude(),
                    'longitude' => $alert->getLongitude(),
                    'accuracy' => $alert->getAccuracy(),
                ];
            }

            $update = new Update(
                'notifications',
                json_encode($data)
            );

            $this->hub->publish($update);
        } catch (\Exception $e) {
            error_log('Erreur Mercure Emergency QR: ' . $e->getMessage());
        }
    }

    private function sendEmergencyEmail(EmergencyQrAlert $alert): void
    {
        $lat = $alert->hasLocation() ? (float)$alert->getLatitude() : 0.0;
        $lon = $alert->hasLocation() ? (float)$alert->getLongitude() : 0.0;
        $googleMapsUrl = $lat && $lon
            ? "https://www.google.com/maps?q={$lat},{$lon}"
            : 'Position non disponible';

        // Utiliser la même méthode que pour SOS
        $this->emailNotificationService->sendSosEmail(
            $alert->getId(),
            'QR Urgence - ' . $alert->getQrCode()->getName(),
            $lat,
            $lon,
            sprintf(
                "ALERTE URGENCE (QR Code)\n\nZone: %s\nRaison: %s\nHeure: %s\n\nGoogle Maps: %s",
                $alert->getQrCode()->getName(),
                $alert->getReason() ?? 'Non spécifiée',
                $alert->getCreatedAt()->format('d/m/Y H:i:s'),
                $googleMapsUrl
            )
        );
    }

    public function resolve(EmergencyQrAlert $alert, User $by): void
    {
        if (!$alert->isActive()) {
            return;
        }

        $alert->resolve($by);
        $this->em->flush();
    }

    private function getSystemUser(): ?User
    {
        // Get first active admin user for automated entries
        return $this->userRepository->findOneBy(['isActive' => true], ['id' => 'ASC']);
    }
}
