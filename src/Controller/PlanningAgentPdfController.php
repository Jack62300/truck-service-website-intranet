<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/planning')]
#[IsGranted('ROLE_ADMIN')]
class PlanningAgentPdfController extends AbstractController
{
    #[Route('/agent/{id}/pdf', name: 'planning_agent_pdf', methods: ['GET'])]
    public function exportAgentPlanningPdf(
        User $agent,
        PlanningShiftRepository $repo,
        Pdf $knpSnappyPdf
    ): Response {
        $start = new \DateTimeImmutable('today 00:00:00');
        $end   = $start->modify('+6 months');

        // IMPORTANT : utiliser agent, PAS user
        $shifts = $repo->findForAgentBetween($agent, $start, $end);

        $html = $this->renderView('planning/pdf_agent.html.twig', [
            'agent'  => $agent,
            'shifts' => $shifts,
            'start'  => $start,
            'end'    => $end,
        ]);

        $pdfContent = $knpSnappyPdf->getOutputFromHtml($html, [
            'margin-top'    => 10,
            'margin-bottom' => 10,
            'margin-left'   => 10,
            'margin-right'  => 10,
            'encoding'      => 'utf-8',
        ]);

        return new Response(
            $pdfContent,
            200,
            [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'inline; filename="planning_'.$agent->getId().'.pdf"',
            ]
        );
    }
}
