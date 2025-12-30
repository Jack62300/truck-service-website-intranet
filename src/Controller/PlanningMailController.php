<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/planning')]
#[IsGranted('ROLE_ADMIN')]
class PlanningMailController extends AbstractController
{
    #[Route('/agent/{id}/send-email', name: 'planning_agent_send_email', methods: ['POST'])]
    public function sendAgentPlanningEmail(
        User $agent,
        PlanningShiftRepository $repo,
        Pdf $knpSnappyPdf,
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
        $pdfContent = $knpSnappyPdf->getOutputFromHtml($html, [
            'margin-top'    => 10,
            'margin-bottom' => 10,
            'margin-left'   => 10,
            'margin-right'  => 10,
            'encoding'      => 'utf-8',
        ]);

        // =========================
        // EMAIL
        // =========================
        $from = $_ENV['MAILER_FROM'] ?? 'planning@localhost';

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
                "Cordialement,\nTWV"
            )
            ->attach(
                $pdfContent,
                sprintf('planning_%d.pdf', $agent->getId()),
                'application/pdf'
            );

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
