<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class PlanningMailerService
{
    public function __construct(
        private PlanningPdfService $pdfService,
        private MailerInterface $mailer
    ) {}

    public function sendAgentPlanningPdf(User $agent, \DateTimeInterface $from, \DateTimeInterface $to): void
    {
        $pdfContent = $this->pdfService->generateAgentPdf($agent, $from, $to);

        $filename = sprintf(
            'planning_%s_%s_%s.pdf',
            preg_replace('/[^a-zA-Z0-9_\-]/', '_', $agent->getUserIdentifier()),
            $from->format('Ymd'),
            $to->format('Ymd')
        );

        $email = (new Email())
            ->to($agent->getEmail())
            ->subject('Votre planning')
            ->text(sprintf(
                "Bonjour,\n\nVeuillez trouver en pièce jointe votre planning (%s au %s).\n\nCordialement.",
                $from->format('d/m/Y'),
                $to->format('d/m/Y')
            ))
            ->attach($pdfContent, $filename, 'application/pdf');

        $this->mailer->send($email);
    }
}
