<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailAlertNotifier implements AlertNotifierInterface
{
    public function __construct(
        private MailerInterface $mailer,
        private string $recipients
    ) {}

    public function notify(string $message): void
    {
        $emails = explode(',', $this->recipients);

        foreach ($emails as $recipient) {
            $email = (new Email())
                ->from('alert@site.com')
                ->to(trim($recipient))
                ->subject('Alerte inactivité du site')
                ->text($message);

            $this->mailer->send($email);
        }
    }
}
