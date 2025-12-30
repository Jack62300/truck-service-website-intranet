<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use Knp\Snappy\Pdf;
use Twig\Environment;

class PlanningPdfService
{
    public function __construct(
        private PlanningShiftRepository $repo,
        private Environment $twig,
        private Pdf $pdf
    ) {}

    public function generateAgentPdf(User $agent, \DateTimeInterface $from, \DateTimeInterface $to): string
    {
        $shifts = $this->repo->findForAgentInRange($agent, $from, $to);

        $html = $this->twig->render('planning/pdf_agent.html.twig', [
            'agent' => $agent,
            'shifts' => $shifts,
            'from' => $from,
            'to' => $to,
        ]);

        return $this->pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'margin-top' => 10,
            'margin-bottom' => 10,
            'margin-left' => 10,
            'margin-right' => 10,
        ]);
    }

    public function generateGlobalPdf(array $shifts, array $filters = []): string
    {
        $html = $this->twig->render('planning/pdf_global.html.twig', [
            'shifts' => $shifts,
            'filters' => $filters,
        ]);

        return $this->pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'margin-top' => 10,
            'margin-bottom' => 10,
            'margin-left' => 10,
            'margin-right' => 10,
        ]);
    }
}
