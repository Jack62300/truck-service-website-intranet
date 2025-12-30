<?php

namespace App\Controller;

use App\Repository\PlanningShiftRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/planning/calendar')]
class PlanningCalendarController extends AbstractController
{
    /**
     * ===========================
     * DRAG & DROP / RESIZE
     * ===========================
     */
    #[Route('/update', name: 'planning_calendar_update', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(
        Request $request,
        PlanningShiftRepository $repo,
        EntityManagerInterface $em
    ): JsonResponse {
        if (!$request->isXmlHttpRequest()) {
            return $this->json(['error' => 'Bad request'], 400);
        }

        $data = json_decode($request->getContent(), true);

        if (
            !isset($data['id'], $data['start']) ||
            empty($data['id'])
        ) {
            return $this->json(['error' => 'Invalid payload'], 400);
        }

        $shift = $repo->find($data['id']);
        if (!$shift) {
            return $this->json(['error' => 'Shift not found'], 404);
        }

        try {
            // ⚠️ FullCalendar envoie ISO 8601 en heure locale (timeZone: local)
            $start = new \DateTimeImmutable($data['start']);
            $shift->setStartAt($start);

            if (!empty($data['end'])) {
                $end = new \DateTimeImmutable($data['end']);
                $shift->setEndAt($end);
            }
        } catch (\Exception) {
            return $this->json(['error' => 'Invalid dates'], 400);
        }

        $em->flush();

        return $this->json(['success' => true]);
    }

    /**
     * ===========================
     * EXPORT PDF
     * ===========================
     */
    #[Route('/pdf', name: 'planning_calendar_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function pdf(
        Request $request,
        PlanningShiftRepository $repo,
        Pdf $knpSnappyPdf
    ): Response {
        if (
            !$request->query->has('start') ||
            !$request->query->has('end')
        ) {
            throw $this->createNotFoundException();
        }

        $start = new \DateTimeImmutable($request->query->get('start'));
        $end   = new \DateTimeImmutable($request->query->get('end'));

        $shifts = $repo->findBetween($start, $end);

        $html = $this->renderView('planning/pdf.html.twig', [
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
                'Content-Disposition' => 'inline; filename="planning.pdf"',
            ]
        );
    }
}
