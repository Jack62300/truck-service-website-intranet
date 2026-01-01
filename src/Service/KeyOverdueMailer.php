<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * Service dédié à l’alerte email pour les clés non restituées
 */
class KeyOverdueMailer
{
    private MailerInterface $mailer;
    private string $from;
    private string $fromName;
    private array $recipients;

    public function __construct(
        MailerInterface $mailer,
        string $from,
        string $fromName,
        array $recipients
    ) {
        $this->mailer = $mailer;
        $this->from = $from;
        $this->fromName = $fromName;
        $this->recipients = $recipients;
    }

    public function sendOverdueEmail(
        string $keyNumber,
        string $keyDescription,
        string $borrowerName,
        string $plateOrService,
        \DateTimeInterface $borrowedAt
    ): void {
        $email = (new Email())
            ->from(sprintf('%s <%s>', $this->fromName, $this->from))
            ->to(...$this->recipients)
            ->subject('⚠️ Clé non restituée depuis plus d’une heure')
            ->html(sprintf(
                '
                <h2>Alerte – Clé non restituée</h2>
                <p><strong>Clé :</strong> %s (%s)</p>
                <p><strong>Emprunteur :</strong> %s</p>
                <p><strong>Service / Véhicule :</strong> %s</p>
                <p><strong>Empruntée le :</strong> %s</p>
                ',
                htmlspecialchars($keyNumber),
                htmlspecialchars($keyDescription),
                htmlspecialchars($borrowerName),
                htmlspecialchars($plateOrService),
                $borrowedAt->format('d/m/Y H:i')
            ));

        $this->mailer->send($email);
    }
}
