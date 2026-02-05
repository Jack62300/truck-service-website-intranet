<?php

namespace App\Service;

use App\Entity\BonIntervention;
use App\Entity\EmailLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Environment;

class BonInterventionEmailService
{
    private string $mailerFrom;

    public function __construct(
        private MailerInterface $mailer,
        private EntityManagerInterface $em,
        private BonInterventionPdfService $pdfService,
        private Environment $twig,
        private ?Security $security = null,
        ?string $mailerFrom = null
    ) {
        $this->mailerFrom = $mailerFrom ?? 'noreply@securitydashboard.fr';
    }

    /**
     * Send a bon d'intervention by email
     */
    public function sendBonIntervention(
        BonIntervention $bon,
        string $recipientEmail,
        array $ccEmails = []
    ): bool {
        $from = $this->mailerFrom;

        try {
            // Generate PDF content
            $pdfContent = $this->pdfService->generatePdf($bon);

            // Create email body
            $body = $this->twig->render('emails/bon_intervention.html.twig', [
                'bon' => $bon,
            ]);

            // Create email
            $email = (new Email())
                ->from($from)
                ->to($recipientEmail)
                ->subject(sprintf(
                    'Bon d\'intervention %s - %s',
                    $bon->getReference(),
                    $bon->getSite()->getName()
                ))
                ->html($body)
                ->attach(
                    $pdfContent,
                    $this->pdfService->generateFilename($bon),
                    'application/pdf'
                );

            // Add CC recipients
            foreach ($ccEmails as $ccEmail) {
                $ccEmail = trim($ccEmail);
                if (filter_var($ccEmail, FILTER_VALIDATE_EMAIL)) {
                    $email->addCc($ccEmail);
                }
            }

            // Send email
            $this->mailer->send($email);

            // Update bon status
            $bon->setStatus(BonIntervention::STATUS_SENT);
            $bon->setSentAt(new \DateTime());
            $bon->setRecipientEmail($recipientEmail);
            $bon->setCcEmails(implode(',', $ccEmails));

            // Save PDF file
            $pdfFilename = $this->pdfService->generateAndSavePdf($bon);
            $bon->setPdfFilename($pdfFilename);

            $this->em->flush();

            // Log success
            $this->logEmail(
                $bon,
                $recipientEmail,
                'sent',
                null,
                $ccEmails
            );

            return true;

        } catch (TransportExceptionInterface $e) {
            // Log failure
            $this->logEmail(
                $bon,
                $recipientEmail,
                'failed',
                $e->getMessage(),
                $ccEmails
            );

            return false;
        } catch (\Exception $e) {
            // Log other errors
            $this->logEmail(
                $bon,
                $recipientEmail,
                'failed',
                'Erreur: ' . $e->getMessage(),
                $ccEmails
            );

            return false;
        }
    }

    /**
     * Log email to database
     */
    private function logEmail(
        BonIntervention $bon,
        string $recipient,
        string $status,
        ?string $errorMessage = null,
        array $ccEmails = []
    ): void {
        $log = new EmailLog();
        $log->setType('bon_intervention');
        $log->setRecipient($recipient);
        $log->setSubject(sprintf(
            'Bon d\'intervention %s - %s',
            $bon->getReference(),
            $bon->getSite()->getName()
        ));
        $log->setBody(sprintf(
            'Bon d\'intervention envoyé: %s pour le site %s',
            $bon->getReference(),
            $bon->getSite()->getName()
        ));
        $log->setStatus($status);
        $log->setErrorMessage($errorMessage);
        $log->setMetadata([
            'bon_id' => $bon->getId(),
            'bon_reference' => $bon->getReference(),
            'site_id' => $bon->getSite()->getId(),
            'site_name' => $bon->getSite()->getName(),
            'cc_emails' => $ccEmails,
        ]);

        // Set current user
        if ($this->security && $this->security->getUser() instanceof User) {
            $log->setSentBy($this->security->getUser());
        }

        $this->em->persist($log);
        $this->em->flush();
    }

    /**
     * Validate email addresses
     */
    public function validateEmails(string $recipientEmail, string $ccEmailsString = ''): array
    {
        $errors = [];

        // Validate main recipient
        if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L\'adresse email principale n\'est pas valide.';
        }

        // Validate CC emails
        if (!empty($ccEmailsString)) {
            $ccEmails = array_filter(array_map('trim', explode(',', $ccEmailsString)));
            foreach ($ccEmails as $ccEmail) {
                if (!filter_var($ccEmail, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = sprintf('L\'adresse email "%s" n\'est pas valide.', $ccEmail);
                }
            }
        }

        return $errors;
    }
}
