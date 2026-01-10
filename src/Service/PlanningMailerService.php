<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class PlanningMailerService
{
    public function __construct(
        private PlanningPdfService $pdfService,
        private IcsGeneratorService $icsGenerator,
        private PlanningShiftRepository $shiftRepository,
        private MailerInterface $mailer
    ) {}

    public function sendAgentPlanningPdf(User $agent, \DateTimeInterface $from, \DateTimeInterface $to): void
    {
        // Générer le PDF
        $pdfContent = $this->pdfService->generateAgentPdf($agent, $from, $to);

        // Récupérer les shifts pour le fichier ICS
        $shifts = $this->shiftRepository->findForAgentBetween($agent, $from, $to);

        // Générer le fichier ICS
        $icsContent = $this->icsGenerator->generateIcsForAgent($agent, $shifts);

        $baseFilename = sprintf(
            'planning_%s_%s_%s',
            preg_replace('/[^a-zA-Z0-9_\-]/', '_', $agent->getUserIdentifier()),
            $from->format('Ymd'),
            $to->format('Ymd')
        );

        $email = (new Email())
            ->to($agent->getEmail())
            ->subject('Votre planning')
            ->text(sprintf(
                "Bonjour,\n\n" .
                "Veuillez trouver en pièce jointe votre planning (%s au %s).\n\n" .
                "Vous trouverez :\n" .
                "- Le fichier PDF pour consultation\n" .
                "- Le fichier ICS pour importer dans votre calendrier (Google Calendar, Outlook, Apple Calendar, etc.)\n\n" .
                "Cordialement.",
                $from->format('d/m/Y'),
                $to->format('d/m/Y')
            ))
            ->attach($pdfContent, $baseFilename . '.pdf', 'application/pdf')
            ->attach($icsContent, $baseFilename . '.ics', 'text/calendar');

        $this->mailer->send($email);
    }
}
