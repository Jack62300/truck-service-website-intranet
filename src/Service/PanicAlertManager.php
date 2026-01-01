<?php

namespace App\Service;

use App\Entity\PanicAlert;
use App\Entity\User;
use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class PanicAlertManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MailerInterface $mailer,
        private readonly SettingRepository $settingRepo,
        private readonly MainLogManager $mainLogManager,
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

        // 3) Email (si configuré)
        $to = $this->settingRepo->getValue('panic_alert_email');
        if ($to) {
            $this->mailer->send(
                (new Email())
                    ->to($to)
                    ->subject('ALERTE SOS')
                    ->text(sprintf(
                        "ALERTE SOS\n\nAgent: %s\nDate: %s\n",
                        $alert->getAgentFullName(),
                        $alert->getCreatedAt()->format('d/m/Y H:i:s')
                    ))
            );
        }

        return $alert;
    }
}
