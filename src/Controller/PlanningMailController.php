<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use App\Security\Permission;
use App\Service\IcsGeneratorService;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/planning')]
#[IsGranted(Permission::PLANNING_EXPORT)]
class PlanningMailController extends AbstractController
{
    public function __construct(
        private string $mailerFrom
    ) {}

    #[Route('/agent/{id}/send-email', name: 'planning_agent_send_email', methods: ['POST'])]
    public function sendAgentPlanningEmail(
        User $agent,
        PlanningShiftRepository $repo,
        Pdf $knpSnappyPdf,
        IcsGeneratorService $icsGenerator,
        MailerInterface $mailer
    ): RedirectResponse {
        // =========================
        // PÉRIODE DU PDF
        // =========================
        $start = new \DateTimeImmutable('today 00:00:00');
        $end   = $start->modify('+6 months');

        // =========================
        // RÉCUPÉRATION DES SHIFTS
        // (IMPORTANT : agent, PAS user)
        // =========================
        $shifts = $repo->findForAgentBetween(
            $agent,
            $start,
            $end
        );

        // =========================
        // RENDU HTML POUR PDF
        // =========================
        $html = $this->renderView('planning/pdf_agent.html.twig', [
            'agent'  => $agent,
            'shifts' => $shifts,
            'start'  => $start, // OBLIGATOIRE pour Twig
            'end'    => $end,   // OBLIGATOIRE pour Twig
        ]);

        // =========================
        // GÉNÉRATION DU PDF
        // =========================
        $pdfContent = $knpSnappyPdf->getOutputFromHtml($html);

        // =========================
        // GÉNÉRATION DU FICHIER ICS
        // =========================
        $icsContent = $icsGenerator->generateIcsForAgent($agent, $shifts);

        // =========================
        // EMAIL
        // =========================
        $from = $this->mailerFrom;

        $baseFilename = sprintf('planning_%d', $agent->getId());

        $email = (new Email())
            ->from($from)
            ->to($agent->getEmail())
            ->subject(sprintf(
                'Votre planning (6 mois) – %s %s',
                $agent->getPrenom(),
                $agent->getNom()
            ))
            ->text(
                "Bonjour,\n\n" .
                "Veuillez trouver votre planning en pièce jointe.\n\n" .
                "Vous trouverez :\n" .
                "- Le fichier PDF pour consultation\n" .
                "- Le fichier ICS pour importer dans votre calendrier (Google Calendar, Outlook, Apple Calendar, etc.)\n\n" .
                "Cordialement,\nTWV"
            )
            ->attach($pdfContent, $baseFilename . '.pdf', 'application/pdf')
            ->attach($icsContent, $baseFilename . '.ics', 'text/calendar');

        $mailer->send($email);

        // =========================
        // FEEDBACK UI
        // =========================
        $this->addFlash(
            'success',
            'Planning envoyé à ' . $agent->getEmail()
        );

        return $this->redirectToRoute('planning_calendar');
    }
}
