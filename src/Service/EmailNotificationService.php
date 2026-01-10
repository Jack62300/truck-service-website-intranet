<?php

namespace App\Service;

use App\Entity\EmailLog;
use App\Entity\User;
use App\Repository\EmailContactRepository;
use App\Repository\EmailLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Core\Security;

class EmailNotificationService
{
    public function __construct(
        private EmailContactRepository $contactRepository,
        private EmailLogRepository $logRepository,
        private MailerInterface $mailer,
        private EntityManagerInterface $em,
        private ?Security $security = null
    ) {}

    /**
     * Envoie un email de notification pour un type donné
     *
     * @param string $type Type de notification (commandes, sos, conges, clefs, incidents)
     * @param string $subject Sujet de l'email
     * @param string $body Corps de l'email (texte ou HTML)
     * @param array $attachments Fichiers à attacher [['content' => string, 'filename' => string, 'contentType' => string], ...]
     * @param array $metadata Métadonnées additionnelles à logger
     * @return bool True si au moins un email a été envoyé avec succès
     */
    public function sendNotification(
        string $type,
        string $subject,
        string $body,
        array $attachments = [],
        array $metadata = []
    ): bool {
        // Récupérer tous les contacts actifs pour ce type
        $contacts = $this->contactRepository->findActiveByType($type);

        if (empty($contacts)) {
            // Logger l'échec si aucun contact n'est configuré
            $this->logEmail(
                $type,
                'N/A',
                $subject,
                $body,
                'failed',
                'Aucun contact actif configuré pour le type: ' . $type,
                $metadata
            );
            return false;
        }

        $successCount = 0;
        $from = $_ENV['MAILER_FROM'] ?? 'noreply@twvwebsite.osc-fr1.scalingo.io';

        foreach ($contacts as $contact) {
            try {
                $email = (new Email())
                    ->from($from)
                    ->to($contact->getEmail())
                    ->subject($subject);

                // Déterminer si le corps est HTML ou texte
                if (str_contains($body, '<html') || str_contains($body, '<!DOCTYPE')) {
                    $email->html($body);
                } else {
                    $email->text($body);
                }

                // Ajouter les pièces jointes
                foreach ($attachments as $attachment) {
                    $email->attach(
                        $attachment['content'],
                        $attachment['filename'],
                        $attachment['contentType']
                    );
                }

                $this->mailer->send($email);

                // Logger le succès
                $this->logEmail(
                    $type,
                    $contact->getEmail(),
                    $subject,
                    $body,
                    'sent',
                    null,
                    array_merge($metadata, ['contact_id' => $contact->getId()])
                );

                $successCount++;
            } catch (TransportExceptionInterface $e) {
                // Logger l'échec
                $this->logEmail(
                    $type,
                    $contact->getEmail(),
                    $subject,
                    $body,
                    'failed',
                    $e->getMessage(),
                    array_merge($metadata, ['contact_id' => $contact->getId()])
                );
            }
        }

        return $successCount > 0;
    }

    /**
     * Envoie un email pour une commande en attente de validation
     */
    public function sendOrderValidationEmail(
        int $orderId,
        string $siteName,
        string $pdfContent
    ): bool {
        $subject = "Nouvelle commande en attente de validation - Site: {$siteName}";
        $body = "Bonjour,\n\n" .
            "Une nouvelle commande (#{$orderId}) est en attente de validation pour le site {$siteName}.\n\n" .
            "Veuillez consulter le PDF en pièce jointe pour les détails.\n\n" .
            "Cordialement,\nTWV";

        return $this->sendNotification(
            'commandes',
            $subject,
            $body,
            [
                [
                    'content' => $pdfContent,
                    'filename' => "commande_{$orderId}.pdf",
                    'contentType' => 'application/pdf'
                ]
            ],
            ['order_id' => $orderId, 'site' => $siteName]
        );
    }

    /**
     * Envoie un email pour un SOS avec position
     */
    public function sendSosEmail(
        int $sosId,
        string $agentName,
        float $latitude,
        float $longitude,
        string $message
    ): bool {
        $googleMapsUrl = "https://www.google.com/maps?q={$latitude},{$longitude}";

        $subject = "URGENT: SOS de {$agentName}";
        $body = "ALERTE SOS\n\n" .
            "Agent: {$agentName}\n" .
            "Message: {$message}\n\n" .
            "Position GPS:\n" .
            "Latitude: {$latitude}\n" .
            "Longitude: {$longitude}\n\n" .
            "Voir sur Google Maps: {$googleMapsUrl}\n\n" .
            "Action immédiate requise!";

        return $this->sendNotification(
            'sos',
            $subject,
            $body,
            [],
            [
                'sos_id' => $sosId,
                'agent' => $agentName,
                'latitude' => $latitude,
                'longitude' => $longitude
            ]
        );
    }

    /**
     * Envoie un email pour une demande de congé
     */
    public function sendLeaveRequestEmail(
        int $leaveId,
        string $agentName,
        \DateTimeInterface $startDate,
        \DateTimeInterface $endDate,
        string $reason
    ): bool {
        $subject = "Nouvelle demande de congé - {$agentName}";
        $body = "Bonjour,\n\n" .
            "Une nouvelle demande de congé a été soumise:\n\n" .
            "Agent: {$agentName}\n" .
            "Du: {$startDate->format('d/m/Y')}\n" .
            "Au: {$endDate->format('d/m/Y')}\n" .
            "Raison: {$reason}\n\n" .
            "Cordialement,\nTWV";

        return $this->sendNotification(
            'conges',
            $subject,
            $body,
            [],
            [
                'leave_id' => $leaveId,
                'agent' => $agentName,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d')
            ]
        );
    }

    /**
     * Envoie un email pour une clef non restituée après 1h
     */
    public function sendUnreturnedKeyEmail(
        int $keyLoanId,
        string $agentName,
        string $keyName,
        \DateTimeInterface $loanDate
    ): bool {
        $hoursSinceLoan = (new \DateTimeImmutable())->diff($loanDate)->h;

        $subject = "ATTENTION: Clef non restituée - {$keyName}";
        $body = "Bonjour,\n\n" .
            "Une clef n'a pas été restituée dans les délais:\n\n" .
            "Clef: {$keyName}\n" .
            "Agent: {$agentName}\n" .
            "Empruntée le: {$loanDate->format('d/m/Y à H:i')}\n" .
            "Délai écoulé: {$hoursSinceLoan}h\n\n" .
            "Action requise!\n\n" .
            "Cordialement,\nTWV";

        return $this->sendNotification(
            'clefs',
            $subject,
            $body,
            [],
            [
                'key_loan_id' => $keyLoanId,
                'agent' => $agentName,
                'key' => $keyName,
                'loan_date' => $loanDate->format('Y-m-d H:i:s')
            ]
        );
    }

    /**
     * Envoie un email pour un incident
     */
    public function sendIncidentEmail(
        int $incidentId,
        string $siteName,
        string $severity,
        string $description
    ): bool {
        $subject = "Nouvel incident - {$siteName} [{$severity}]";
        $body = "Bonjour,\n\n" .
            "Un nouvel incident a été signalé:\n\n" .
            "Site: {$siteName}\n" .
            "Gravité: {$severity}\n" .
            "Description: {$description}\n\n" .
            "Cordialement,\nTWV";

        return $this->sendNotification(
            'incidents',
            $subject,
            $body,
            [],
            [
                'incident_id' => $incidentId,
                'site' => $siteName,
                'severity' => $severity
            ]
        );
    }

    /**
     * Enregistre un log d'email
     */
    private function logEmail(
        string $type,
        string $recipient,
        string $subject,
        string $body,
        string $status,
        ?string $errorMessage = null,
        array $metadata = []
    ): void {
        $log = new EmailLog();
        $log->setType($type);
        $log->setRecipient($recipient);
        $log->setSubject($subject);
        $log->setBody($body);
        $log->setStatus($status);
        $log->setErrorMessage($errorMessage);
        $log->setMetadata($metadata);

        // Essayer de récupérer l'utilisateur actuel
        if ($this->security && $this->security->getUser() instanceof User) {
            $log->setSentBy($this->security->getUser());
        }

        $this->em->persist($log);
        $this->em->flush();
    }

    /**
     * Récupère l'historique des emails envoyés
     */
    public function getEmailHistory(string $type = null, int $limit = 100): array
    {
        if ($type) {
            return $this->logRepository->findByType($type, $limit);
        }
        return $this->logRepository->findRecent($limit);
    }
}
