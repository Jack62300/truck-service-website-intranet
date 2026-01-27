<?php

namespace App\Controller;

use App\Entity\PlanningShift;
use App\Form\PlanningFilterType;
use App\Form\PlanningShiftType;
use App\Repository\PlanningShiftRepository;
use App\Security\Permission;
use App\Service\PlanningMailerService;
use App\Service\PlanningPdfService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/planning', name: 'planning_admin_')]
#[IsGranted(Permission::PLANNING_VIEW_ALL)]
class PlanningAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, PlanningShiftRepository $repo): Response
    {
        $filterForm = $this->createForm(PlanningFilterType::class);
        $filterForm->handleRequest($request);

        $data = $filterForm->getData() ?? [];

        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;
        // Normalisation dates => datetime boundaries
        $fromDt = $from ? (new \DateTimeImmutable($from->format('Y-m-d')))->setTime(0, 0) : null;
        $toDt = $to ? (new \DateTimeImmutable($to->format('Y-m-d')))->setTime(23, 59, 59) : null;

        $shifts = $repo->findFiltered(
            $data['agent'] ?? null,
            $fromDt,
            $toDt,
            $data['site'] ?? null,
            $data['poste'] ?? null,
            $data['statut'] ?? null
        );

        // Regrouper et trier les shifts par agent
        $shiftsByAgent = [];
        foreach ($shifts as $shift) {
            $agentNames = $shift->getAgentNames();
            $key = $agentNames ?: 'Non assigné';

            if (!isset($shiftsByAgent[$key])) {
                $shiftsByAgent[$key] = [];
            }
            $shiftsByAgent[$key][] = $shift;
        }

        // Trier les agents par nom (Non assigné en dernier)
        uksort($shiftsByAgent, function($a, $b) {
            if ($a === 'Non assigné') return 1;
            if ($b === 'Non assigné') return -1;
            return strcasecmp($a, $b);
        });

        // Trier les shifts de chaque agent par date de début
        foreach ($shiftsByAgent as &$agentShifts) {
            usort($agentShifts, function($a, $b) {
                return $a->getStartAt() <=> $b->getStartAt();
            });
        }

        return $this->render('planning/admin/index.html.twig', [
            'filterForm' => $filterForm->createView(),
            'shiftsByAgent' => $shiftsByAgent,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $shift = new PlanningShift();

        $form = $this->createForm(PlanningShiftType::class, $shift);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$shift->isValidRange()) {
                $this->addFlash('danger', $this->translator->trans('flash.planning_invalid_range'));
                return $this->render('planning/admin/form.html.twig', [
                    'form' => $form->createView(),
                    'shift' => $shift,
                    'mode' => 'create',
                ]);
            }

            $em->persist($shift);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('planning_admin_index');
        }

        return $this->render('planning/admin/form.html.twig', [
            'form' => $form->createView(),
            'shift' => $shift,
            'mode' => 'create',
        ]);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, PlanningShift $shift, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PlanningShiftType::class, $shift);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$shift->isValidRange()) {
                $this->addFlash('danger', $this->translator->trans('flash.planning_invalid_range'));
                return $this->render('planning/admin/form.html.twig', [
                    'form' => $form->createView(),
                    'shift' => $shift,
                    'mode' => 'edit',
                ]);
            }

            $em->flush();
            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('planning_admin_index');
        }

        return $this->render('planning/admin/form.html.twig', [
            'form' => $form->createView(),
            'shift' => $shift,
            'mode' => 'edit',
        ]);
    }

    #[Route('/{id}', name: 'delete', methods: ['POST'])]
    public function delete(Request $request, PlanningShift $shift, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('planning_delete_'.$shift->getId(), (string)$request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('planning_admin_index');
        }

        $em->remove($shift);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('planning_admin_index');
    }

    #[Route('/export/pdf', name: 'export_pdf', methods: ['GET'])]
    public function exportPdf(Request $request, PlanningShiftRepository $repo, PlanningPdfService $pdfService): Response
    {
        // Reprend exactement les filtres de l’index (GET)
        $filterForm = $this->createForm(PlanningFilterType::class);
        $filterForm->handleRequest($request);
        $data = $filterForm->getData() ?? [];

        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;
        $fromDt = $from ? (new \DateTimeImmutable($from->format('Y-m-d')))->setTime(0, 0) : null;
        $toDt = $to ? (new \DateTimeImmutable($to->format('Y-m-d')))->setTime(23, 59, 59) : null;

        $shifts = $repo->findFiltered(
            $data['agent'] ?? null,
            $fromDt,
            $toDt,
            $data['site'] ?? null,
            $data['poste'] ?? null,
            $data['statut'] ?? null
        );

        $pdf = $pdfService->generateGlobalPdf($shifts, [
            'agent' => $data['agent'] ?? null,
            'from' => $fromDt,
            'to' => $toDt,
            'site' => $data['site'] ?? null,
            'poste' => $data['poste'] ?? null,
            'statut' => $data['statut'] ?? null,
        ]);

        $tmp = tempnam(sys_get_temp_dir(), 'planning_').'.pdf';
        file_put_contents($tmp, $pdf);

        $response = new BinaryFileResponse($tmp);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'planning_global.pdf'
        );
        $response->deleteFileAfterSend(true);

        return $response;
    }

    #[Route('/agent/{id}/send-pdf', name: 'send_agent_pdf', methods: ['POST'])]
    public function sendAgentPdf(Request $request, \App\Entity\User $agent, PlanningMailerService $mailer): Response
    {
        if (!$this->isCsrfTokenValid('planning_send_'.$agent->getId(), (string)$request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('planning_admin_index');
        }

        // Envoyer TOUT le planning de l'agent (6 mois)
        $fromDt = new \DateTimeImmutable('today 00:00:00');
        $toDt = $fromDt->modify('+6 months');

        $mailer->sendAgentPlanningPdf($agent, $fromDt, $toDt);

        $this->addFlash('success', $this->translator->trans('flash.planning_sent', ['%email%' => $agent->getEmail()]));
        return $this->redirectToRoute('planning_admin_index');
    }
}
