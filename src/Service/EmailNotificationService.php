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
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Security;

class EmailNotificationService
{
    private string $baseUrl;
    private string $mailerFrom;

    public function __construct(
        private EmailContactRepository $contactRepository,
        private EmailLogRepository $logRepository,
        private MailerInterface $mailer,
        private EntityManagerInterface $em,
        private UrlGeneratorInterface $urlGenerator,
        private ?Security $security = null,
        ?string $mailerFrom = null
    ) {
        $this->baseUrl = $_ENV['APP_URL'] ?? 'https://twv.securitydashboard.fr';
        $this->mailerFrom = $mailerFrom ?? 'noreply@securitydashboard.fr';
    }

    /**
     * Génère le template HTML de base pour les emails
     */
    private function generateHtmlTemplate(string $title, string $content, ?string $buttonText = null, ?string $buttonUrl = null, string $priority = 'normal'): string
    {
        $priorityColor = match($priority) {
            'urgent' => '#dc3545',
            'warning' => '#ffc107',
            'success' => '#28a745',
            default => '#0056b3'
        };

        $priorityBgColor = match($priority) {
            'urgent' => '#fff5f5',
            'warning' => '#fffbf0',
            'success' => '#f0fff4',
            default => '#f8f9fa'
        };

        $button = '';
        if ($buttonText && $buttonUrl) {
            $button = <<<HTML
            <div style="text-align: center; margin: 30px 0;">
                <a href="{$buttonUrl}" style="display: inline-block; padding: 14px 28px; background-color: {$priorityColor}; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px;">
                    {$buttonText}
                </a>
            </div>
HTML;
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, {$priorityColor} 0%, #003366 100%); padding: 30px; border-radius: 8px 8px 0 0;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <h1 style="margin: 0; color: #ffffff; font-size: 24px; font-weight: bold;">TWV Intranet</h1>
                                        <p style="margin: 5px 0 0; color: rgba(255,255,255,0.8); font-size: 14px;">{$title}</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <!-- Content -->
                    <tr>
                        <td style="padding: 30px; background-color: {$priorityBgColor};">
                            {$content}
                            {$button}
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="padding: 20px 30px; background-color: #f8f9fa; border-radius: 0 0 8px 8px; border-top: 1px solid #e9ecef;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="text-align: center;">
                                        <p style="margin: 0; color: #6c757d; font-size: 12px;">
                                            Cet email a été envoyé automatiquement par TWV Intranet.
                                        </p>
                                        <p style="margin: 5px 0 0; color: #6c757d; font-size: 12px;">
                                            <a href="{$this->baseUrl}" style="color: #0056b3; text-decoration: none;">Accéder à l'intranet</a>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Génère une ligne d'information pour le template
     */
    private function generateInfoRow(string $label, string $value, string $icon = ''): string
    {
        $iconHtml = $icon ? "<span style=\"margin-right: 8px;\">{$icon}</span>" : '';
        return <<<HTML
        <tr>
            <td style="padding: 8px 0; border-bottom: 1px solid #e9ecef;">
                <span style="color: #6c757d; font-size: 13px;">{$iconHtml}{$label}</span>
            </td>
            <td style="padding: 8px 0; border-bottom: 1px solid #e9ecef; text-align: right;">
                <span style="color: #212529; font-size: 14px; font-weight: 500;">{$value}</span>
            </td>
        </tr>
HTML;
    }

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

        error_log("[EmailNotificationService] sendNotification type='$type' - Found " . count($contacts) . " active contacts");

        if (empty($contacts)) {
            // Logger l'échec si aucun contact n'est configuré
            error_log("[EmailNotificationService] No active contacts found for type: $type");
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
        $from = $this->mailerFrom;

        foreach ($contacts as $contact) {
            try {
                error_log("[EmailNotificationService] Sending to: " . $contact->getEmail() . " (contact ID: " . $contact->getId() . ")");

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

                error_log("[EmailNotificationService] Email sent successfully to: " . $contact->getEmail());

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
                error_log("[EmailNotificationService] Transport error for " . $contact->getEmail() . ": " . $e->getMessage());
                // Logger l'échec (erreur de transport)
                $this->logEmail(
                    $type,
                    $contact->getEmail(),
                    $subject,
                    $body,
                    'failed',
                    'Transport error: ' . $e->getMessage(),
                    array_merge($metadata, ['contact_id' => $contact->getId()])
                );
            } catch (\Exception $e) {
                error_log("[EmailNotificationService] Error for " . $contact->getEmail() . ": " . $e->getMessage());
                // Logger l'échec (autre erreur)
                $this->logEmail(
                    $type,
                    $contact->getEmail(),
                    $subject,
                    $body,
                    'failed',
                    'Error: ' . $e->getMessage(),
                    array_merge($metadata, ['contact_id' => $contact->getId()])
                );
            }
        }

        error_log("[EmailNotificationService] sendNotification complete - successCount: $successCount, total contacts: " . count($contacts));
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

        $adminUrl = $this->baseUrl . '/admin/boutique/commandes/' . $orderId;

        $content = <<<HTML
        <div style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 15px; color: #212529; font-size: 20px;">Nouvelle commande #{$orderId}</h2>
            <p style="margin: 0 0 20px; color: #495057; line-height: 1.6;">
                Une nouvelle commande est en attente de validation. Le bon de commande est joint à cet email en PDF.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Commande', "#{$orderId}")}
            {$this->generateInfoRow('Site', $siteName)}
            {$this->generateInfoRow('Statut', '<span style="color: #ffc107; font-weight: bold;">En attente</span>')}
        </table>
        <p style="margin: 20px 0 0; color: #6c757d; font-size: 13px; font-style: italic;">
            Le PDF de la commande est en pièce jointe de cet email.
        </p>
HTML;

        $body = $this->generateHtmlTemplate(
            'Commande en attente de validation',
            $content,
            'Voir la commande',
            $adminUrl,
            'warning'
        );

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
        $escapedMessage = htmlspecialchars($message);

        $subject = "URGENT: SOS de {$agentName}";

        $content = <<<HTML
        <div style="margin-bottom: 20px; padding: 15px; background-color: #dc3545; border-radius: 6px; text-align: center;">
            <h2 style="margin: 0; color: #ffffff; font-size: 24px; text-transform: uppercase; letter-spacing: 2px;">ALERTE SOS</h2>
        </div>
        <div style="margin-bottom: 20px;">
            <p style="margin: 0 0 15px; color: #dc3545; font-size: 16px; font-weight: bold;">
                Action immédiate requise!
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Agent', $agentName)}
            {$this->generateInfoRow('Message', $escapedMessage)}
            {$this->generateInfoRow('Latitude', (string)$latitude)}
            {$this->generateInfoRow('Longitude', (string)$longitude)}
        </table>
        <div style="margin-top: 20px; padding: 15px; background-color: #e8f4f8; border-radius: 6px; border-left: 4px solid #17a2b8;">
            <p style="margin: 0 0 10px; color: #212529; font-size: 14px; font-weight: bold;">Position GPS</p>
            <p style="margin: 0; color: #495057; font-size: 13px;">
                Cliquez sur le bouton ci-dessous pour voir la position exacte sur Google Maps.
            </p>
        </div>
HTML;

        $body = $this->generateHtmlTemplate(
            'ALERTE SOS - ' . $agentName,
            $content,
            'Voir sur Google Maps',
            $googleMapsUrl,
            'urgent'
        );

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
        $escapedReason = htmlspecialchars($reason);

        $adminUrl = $this->baseUrl . '/time-off/' . $leaveId;
        $pendingUrl = $this->baseUrl . '/time-off/pending';

        // Calculer le nombre de jours
        $interval = $startDate->diff($endDate);
        $days = $interval->days + 1;
        $daysText = $days > 1 ? "{$days} jours" : "1 jour";

        $content = <<<HTML
        <div style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 15px; color: #212529; font-size: 20px;">Nouvelle demande de congé</h2>
            <p style="margin: 0 0 20px; color: #495057; line-height: 1.6;">
                Un agent a soumis une demande de congé qui nécessite votre validation.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Agent', $agentName)}
            {$this->generateInfoRow('Du', $startDate->format('d/m/Y'))}
            {$this->generateInfoRow('Au', $endDate->format('d/m/Y'))}
            {$this->generateInfoRow('Durée', $daysText)}
            {$this->generateInfoRow('Motif', $escapedReason)}
        </table>
        <div style="margin-top: 20px; text-align: center;">
            <p style="margin: 0; color: #6c757d; font-size: 13px;">
                <a href="{$pendingUrl}" style="color: #0056b3; text-decoration: none;">Voir toutes les demandes en attente</a>
            </p>
        </div>
HTML;

        $body = $this->generateHtmlTemplate(
            'Demande de congé',
            $content,
            'Voir la demande',
            $adminUrl,
            'normal'
        );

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
        $now = new \DateTimeImmutable();
        $diff = $now->diff($loanDate);
        $hoursSinceLoan = $diff->h + ($diff->days * 24);

        $subject = "ATTENTION: Clef non restituée - {$keyName}";

        $adminUrl = $this->baseUrl . '/admin/cles';

        $content = <<<HTML
        <div style="margin-bottom: 20px; padding: 15px; background-color: #ffc107; border-radius: 6px;">
            <h2 style="margin: 0; color: #212529; font-size: 18px;">Clef non restituée</h2>
        </div>
        <div style="margin-bottom: 20px;">
            <p style="margin: 0 0 15px; color: #856404; font-size: 14px; font-weight: bold;">
                Une clef n'a pas été restituée dans les délais prévus.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Clef', $keyName)}
            {$this->generateInfoRow('Agent', $agentName)}
            {$this->generateInfoRow('Empruntée le', $loanDate->format('d/m/Y à H:i'))}
            {$this->generateInfoRow('Temps écoulé', '<span style="color: #dc3545; font-weight: bold;">' . $hoursSinceLoan . 'h</span>')}
        </table>
        <div style="margin-top: 20px; padding: 15px; background-color: #fff3cd; border-radius: 6px; border-left: 4px solid #ffc107;">
            <p style="margin: 0; color: #856404; font-size: 13px;">
                Merci de contacter l'agent concerné pour récupérer la clef.
            </p>
        </div>
HTML;

        $body = $this->generateHtmlTemplate(
            'Alerte Clef',
            $content,
            'Gérer les clefs',
            $adminUrl,
            'warning'
        );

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
        string $description,
        array $photoFiles = []
    ): bool {
        $subject = "Nouvel incident - {$siteName} [{$severity}]";
        $escapedDescription = htmlspecialchars($description);

        $adminUrl = $this->baseUrl . '/admin/rapports/' . $incidentId;
        $allIncidentsUrl = $this->baseUrl . '/admin/rapports';

        // Déterminer la couleur selon la gravité
        $severityColor = match(strtolower($severity)) {
            'critique', 'critical' => '#dc3545',
            'élevée', 'high', 'haute' => '#fd7e14',
            'moyenne', 'medium' => '#ffc107',
            default => '#17a2b8'
        };

        $severityBadge = '<span style="display: inline-block; padding: 4px 12px; background-color: ' . $severityColor . '; color: #ffffff; border-radius: 4px; font-size: 12px; font-weight: bold; text-transform: uppercase;">' . htmlspecialchars($severity) . '</span>';

        $priority = match(strtolower($severity)) {
            'critique', 'critical', 'élevée', 'high', 'haute' => 'urgent',
            'moyenne', 'medium' => 'warning',
            default => 'normal'
        };

        $content = <<<HTML
        <div style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 15px; color: #212529; font-size: 20px;">Nouvel incident signalé</h2>
            <p style="margin: 0 0 20px; color: #495057; line-height: 1.6;">
                Un nouvel incident a été créé et nécessite votre attention.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Rapport', "#{$incidentId}")}
            {$this->generateInfoRow('Site', $siteName)}
            {$this->generateInfoRow('Gravité', $severityBadge)}
        </table>
        <div style="margin-top: 20px; padding: 15px; background-color: #f8f9fa; border-radius: 6px; border: 1px solid #e9ecef;">
            <p style="margin: 0 0 10px; color: #212529; font-size: 14px; font-weight: bold;">Description</p>
            <p style="margin: 0; color: #495057; font-size: 14px; line-height: 1.6; white-space: pre-wrap;">{$escapedDescription}</p>
        </div>
        <div style="margin-top: 20px; text-align: center;">
            <p style="margin: 0; color: #6c757d; font-size: 13px;">
                <a href="{$allIncidentsUrl}" style="color: #0056b3; text-decoration: none;">Voir tous les rapports d'incident</a>
            </p>
        </div>
HTML;

        $body = $this->generateHtmlTemplate(
            'Rapport d\'incident',
            $content,
            'Voir le rapport',
            $adminUrl,
            $priority
        );

        $attachments = [];
        foreach ($photoFiles as $photo) {
            if (isset($photo['path']) && file_exists($photo['path'])) {
                $attachments[] = [
                    'content' => file_get_contents($photo['path']),
                    'filename' => $photo['filename'] ?? basename($photo['path']),
                    'contentType' => mime_content_type($photo['path']) ?: 'image/jpeg',
                ];
            }
        }

        return $this->sendNotification(
            'incidents',
            $subject,
            $body,
            $attachments,
            [
                'incident_id' => $incidentId,
                'site' => $siteName,
                'severity' => $severity
            ]
        );
    }

    /**
     * Envoie un email pour une déconnexion par inactivité
     */
    public function sendIdleLogoutEmail(
        int $userId,
        string $userName,
        string $userEmail,
        \DateTimeInterface $lastActivityAt,
        int $timeoutMinutes = 10
    ): bool {
        $subject = "Déconnexion pour inactivité - {$userName}";

        $adminUrl = $this->baseUrl . '/admin/users/' . $userId;
        $now = new \DateTime();

        $content = <<<HTML
        <div style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 15px; color: #212529; font-size: 20px;">Déconnexion automatique</h2>
            <p style="margin: 0 0 20px; color: #495057; line-height: 1.6;">
                Un utilisateur a été déconnecté automatiquement suite à une période d'inactivité de plus de {$timeoutMinutes} minutes.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Utilisateur', htmlspecialchars($userName))}
            {$this->generateInfoRow('Email', htmlspecialchars($userEmail))}
            {$this->generateInfoRow('Dernière activité', $lastActivityAt->format('d/m/Y à H:i:s'))}
            {$this->generateInfoRow('Déconnexion', $now->format('d/m/Y à H:i:s'))}
            {$this->generateInfoRow('Timeout', "{$timeoutMinutes} minutes")}
        </table>
        <div style="margin-top: 20px; padding: 15px; background-color: #e8f4f8; border-radius: 6px; border-left: 4px solid #17a2b8;">
            <p style="margin: 0; color: #495057; font-size: 13px;">
                Cette déconnexion automatique est une mesure de sécurité pour protéger les sessions inactives.
            </p>
        </div>
HTML;

        $body = $this->generateHtmlTemplate(
            'Déconnexion par inactivité',
            $content,
            'Voir l\'utilisateur',
            $adminUrl,
            'normal'
        );

        return $this->sendNotification(
            'deconnexion_inactivite',
            $subject,
            $body,
            [],
            [
                'user_id' => $userId,
                'user_email' => $userEmail,
                'last_activity' => $lastActivityAt->format('Y-m-d H:i:s'),
                'timeout_minutes' => $timeoutMinutes
            ]
        );
    }

    /**
     * Envoie un email pour un contrôle vélo clôturé
     */
    public function sendBikeControlEmail(
        string $sessionId,
        string $controllerName,
        \DateTimeInterface $controlDate,
        string $shift,
        int $okCount,
        int $issuesCount,
        int $pendingCount,
        string $pdfContent
    ): bool {
        $shiftLabel = $shift === 'jour' ? 'Jour' : 'Nuit';
        $dateFormatted = $controlDate->format('d/m/Y');
        $subject = "Contrôle vélos clôturé - {$dateFormatted} ({$shiftLabel})";

        $adminUrl = $this->baseUrl . '/bike-control/session/' . $sessionId . '/detail';

        $totalBikes = $okCount + $issuesCount + $pendingCount;

        // Couleur basée sur le nombre de problèmes
        $priority = $issuesCount > 5 ? 'urgent' : ($issuesCount > 0 ? 'warning' : 'success');

        $issuesBadge = $issuesCount > 0
            ? '<span style="color: #dc3545; font-weight: bold;">' . $issuesCount . '</span>'
            : '<span style="color: #28a745; font-weight: bold;">0</span>';

        $content = <<<HTML
        <div style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 15px; color: #212529; font-size: 20px;">Contrôle vélos terminé</h2>
            <p style="margin: 0 0 20px; color: #495057; line-height: 1.6;">
                Le contrôle des vélos a été clôturé. Le rapport complet est en pièce jointe.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Date', $dateFormatted)}
            {$this->generateInfoRow('Équipe', $shiftLabel)}
            {$this->generateInfoRow('Contrôlé par', htmlspecialchars($controllerName))}
            {$this->generateInfoRow('Total vélos', (string)$totalBikes)}
            {$this->generateInfoRow('Vélos OK', '<span style="color: #28a745; font-weight: bold;">' . $okCount . '</span>')}
            {$this->generateInfoRow('Vélos avec problèmes', $issuesBadge)}
            {$this->generateInfoRow('Non contrôlés', (string)$pendingCount)}
        </table>
        <p style="margin: 20px 0 0; color: #6c757d; font-size: 13px; font-style: italic;">
            Le rapport PDF détaillé est en pièce jointe de cet email.
        </p>
HTML;

        $body = $this->generateHtmlTemplate(
            'Contrôle vélos clôturé',
            $content,
            'Voir le détail',
            $adminUrl,
            $priority
        );

        $filename = sprintf('controle-velos-%s-%s.pdf',
            $controlDate->format('Y-m-d'),
            $shift
        );

        return $this->sendNotification(
            'controle_velo',
            $subject,
            $body,
            [
                [
                    'content' => $pdfContent,
                    'filename' => $filename,
                    'contentType' => 'application/pdf'
                ]
            ],
            [
                'session_id' => $sessionId,
                'controller' => $controllerName,
                'control_date' => $controlDate->format('Y-m-d'),
                'shift' => $shift,
                'ok_count' => $okCount,
                'issues_count' => $issuesCount
            ]
        );
    }

    /**
     * Envoie un email pour une main courante clôturée
     */
    public function sendMainCouranteEmail(
        int $mainLogId,
        string $shiftName,
        \DateTimeInterface $shiftDate,
        string $closedByName,
        int $entriesCount,
        string $pdfContent
    ): bool {
        $dateFormatted = $shiftDate->format('d/m/Y');
        $subject = "Main courante clôturée - {$shiftName} du {$dateFormatted}";

        $adminUrl = $this->baseUrl . '/admin/main-courantes/' . $mainLogId;

        $content = <<<HTML
        <div style="margin-bottom: 20px;">
            <h2 style="margin: 0 0 15px; color: #212529; font-size: 20px;">Main courante clôturée</h2>
            <p style="margin: 0 0 20px; color: #495057; line-height: 1.6;">
                La main courante a été clôturée. Le rapport complet est en pièce jointe.
            </p>
        </div>
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 6px; border: 1px solid #e9ecef;">
            {$this->generateInfoRow('Poste', $shiftName)}
            {$this->generateInfoRow('Date', $dateFormatted)}
            {$this->generateInfoRow('Clôturée par', htmlspecialchars($closedByName))}
            {$this->generateInfoRow('Entrées', (string)$entriesCount)}
        </table>
        <p style="margin: 20px 0 0; color: #6c757d; font-size: 13px; font-style: italic;">
            Le rapport PDF détaillé est en pièce jointe de cet email.
        </p>
HTML;

        $body = $this->generateHtmlTemplate(
            'Main courante clôturée',
            $content,
            'Voir le détail',
            $adminUrl,
            'normal'
        );

        $filename = sprintf('main-courante-%s-%s.pdf',
            $shiftDate->format('Y-m-d'),
            preg_replace('/[^a-z0-9]/i', '-', strtolower($shiftName))
        );

        return $this->sendNotification(
            'main_courante',
            $subject,
            $body,
            [
                [
                    'content' => $pdfContent,
                    'filename' => $filename,
                    'contentType' => 'application/pdf'
                ]
            ],
            [
                'mainlog_id' => $mainLogId,
                'shift_name' => $shiftName,
                'shift_date' => $shiftDate->format('Y-m-d'),
                'closed_by' => $closedByName,
                'entries_count' => $entriesCount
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
