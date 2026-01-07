<?php

namespace App\Service;

use App\Entity\PanicAlert;
use App\Entity\User;
use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;

class PanicAlertManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SettingRepository $settingRepo,
        private readonly MainLogManager $mainLogManager,
        private readonly AlertNotificationService $alertNotificationService,
    ) {}

    public function trigger(User $user, ?string $message = null): PanicAlert
    {
        // 1) Création alerte
        $alert = new PanicAlert();
        $alert->setTriggeredBy($user);
        $alert->setMessage($message ? trim($message) : null);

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

        return $alert;
    }
}
