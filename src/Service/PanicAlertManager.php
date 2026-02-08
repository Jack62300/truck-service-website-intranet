<?php

namespace App\Service;

use App\Entity\DeviceToken;
use App\Entity\PanicAlert;
use App\Entity\User;
use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class PanicAlertManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SettingRepository $settingRepo,
        private readonly MainLogManager $mainLogManager,
        private readonly AlertNotificationService $alertNotificationService,
        private readonly HubInterface $hub,
        private readonly EmailNotificationService $emailNotificationService,
        private readonly FcmService $fcmService,
    ) {}

    public function trigger(
        User $user,
        ?string $message = null,
        ?string $latitude = null,
        ?string $longitude = null,
        ?int $accuracy = null
    ): PanicAlert
    {
        // 1) Création alerte
        $alert = new PanicAlert();
        $alert->setTriggeredBy($user);
        $alert->setMessage($message ? trim($message) : null);

        // Enregistrer la géolocalisation si disponible
        if ($latitude !== null && $longitude !== null) {
            $alert->setLatitude($latitude);
            $alert->setLongitude($longitude);
            $alert->setAccuracy($accuracy);
        }

        $this->em->persist($alert);
        $this->em->flush();

        // 2) Main courante
        $log = $this->mainLogManager->getOrCreateCurrentMainLog($user);
        $this->mainLogManager->addEntry(
            $log,
            $user,
            sprintf(
                'ALERTE SOS déclenchée par %s.',
                $alert->getAgentFullName()
            )
        );

        // 3) Création d'une alerte interne (remplace l'email)
        $alertMessage = $message ?? sprintf(
            "ALERTE SOS déclenchée par %s %s\n\nDate: %s",
            $user->getPrenom(),
            $user->getNom(),
            $alert->getCreatedAt()->format('d/m/Y H:i:s')
        );

        $this->alertNotificationService->createPanicAlert($user, $alertMessage);

        // 4) Publier sur Mercure pour notifications en temps réel
        $this->publishToMercure($alert);

        // 5) Envoyer email avec position GPS si disponible
        try {
            $lat = $alert->hasLocation() ? (float)$alert->getLatitude() : 0.0;
            $lon = $alert->hasLocation() ? (float)$alert->getLongitude() : 0.0;

            $this->emailNotificationService->sendSosEmail(
                $alert->getId(),
                $alert->getAgentFullName(),
                $lat,
                $lon,
                $message ?? 'Alerte SOS déclenchée'
            );
        } catch (\Exception $e) {
            error_log("Erreur lors de l'envoi de l'email SOS: " . $e->getMessage());
        }

        // 6) Envoyer notification push FCM
        try {
            $tokens = $this->em->getRepository(DeviceToken::class)->findAll();
            error_log("FCM SOS: " . count($tokens) . " device(s) trouvé(s)");
            if (!empty($tokens)) {
                $fcmTokens = array_map(fn(DeviceToken $t) => $t->getFcmToken(), $tokens);
                $lat = $alert->hasLocation() ? (float) $alert->getLatitude() : 0.0;
                $lon = $alert->hasLocation() ? (float) $alert->getLongitude() : 0.0;

                $results = $this->fcmService->sendEmergencyAlert(
                    $fcmTokens,
                    'ALERTE SOS - ' . $alert->getAgentFullName(),
                    $message ?? 'Alerte SOS déclenchée',
                    $lat,
                    $lon,
                    'critical'
                );
                error_log("FCM SOS résultats: " . json_encode($results));
            }
        } catch (\Exception $e) {
            error_log("Erreur FCM SOS: " . $e->getMessage());
        }

        return $alert;
    }

    private function publishToMercure(PanicAlert $alert): void
    {
        try {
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

            $update = new Update(
                'notifications',
                json_encode($data)
            );

            $this->hub->publish($update);
        } catch (\Exception $e) {
            error_log('Erreur Mercure SOS: ' . $e->getMessage());
        }
    }
}
