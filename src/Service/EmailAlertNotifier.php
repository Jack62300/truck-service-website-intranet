<?php

namespace App\Service;

use App\Repository\EmailContactRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailAlertNotifier implements AlertNotifierInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private EmailContactRepository $contactRepository,
        private string $from,
        private string $recipients
    ) {}

    public function notify(string $message): void
    {
        // Priorité : contacts actifs de type "alertes" en base, sinon fallback sur .env
        $emails = $this->contactRepository->findActiveEmailsByType('deconnexion_inactivite');

        if (empty($emails)) {
            $emails = array_filter(array_map('trim', explode(',', $this->recipients)));
        }

        if (empty($emails)) {
            return;
        }

        foreach ($emails as $recipient) {
            $email = (new Email())
                ->from($this->from)
                ->to($recipient)
                ->subject('Alerte inactivité du site')
                ->text($message);

            $this->mailer->send($email);
        }
    }
}
