<?php

namespace App\Controller\Admin;

use App\Entity\Checkpoint;
use App\Entity\PatrolRoute;
use App\Entity\RouteCheckpoint;
use App\Form\CheckpointType;
use App\Repository\CheckpointRepository;
use App\Security\Permission;
use App\Service\PatrolPdfGeneratorService;
use App\Service\QrCodeGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/checkpoints')]
#[IsGranted(Permission::PATROL_ADMIN_EDIT)]
class CheckpointAdminController extends AbstractController
{
    public function __construct(
        private readonly QrCodeGeneratorService $qrGenerator,
        private readonly PatrolPdfGeneratorService $pdfGenerator,
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('', name: 'admin_checkpoints')]
    public function index(EntityManagerInterface $em): Response
    {
        // Charge les checkpoints avec leurs clients pour éviter le lazy loading
        $checkpoints = $em->createQueryBuilder()
            ->select('c', 'cl')
            ->from(Checkpoint::class, 'c')
            ->leftJoin('c.client', 'cl')
            ->orderBy('c.sector', 'ASC')
            ->addOrderBy('cl.name', 'ASC')
            ->addOrderBy('c.identifier', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/checkpoint/index.html.twig', [
            'checkpoints' => $checkpoints,
        ]);
    }

    #[Route('/new', name: 'admin_checkpoint_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $checkpoint = new Checkpoint();
        $form = $this->createForm(CheckpointType::class, $checkpoint);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Generate QR token automatically
            $this->qrGenerator->generateAndSaveToken($checkpoint);

            $em->persist($checkpoint);
            $em->flush();

            // Handle route assignments
            $selectedRoutes = $form->get('routes')->getData();
            foreach ($selectedRoutes as $route) {
                // Calculate next order for this route
                $maxOrder = 0;
                foreach ($route->getRouteCheckpoints() as $rc) {
                    if ($rc->getSequenceOrder() > $maxOrder) {
                        $maxOrder = $rc->getSequenceOrder();
                    }
                }

                $routeCheckpoint = new RouteCheckpoint();
                $routeCheckpoint->setRoute($route);
                $routeCheckpoint->setCheckpoint($checkpoint);
                $routeCheckpoint->setSequenceOrder($maxOrder + 1);
                $em->persist($routeCheckpoint);
            }
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));

            return $this->redirectToRoute('admin_checkpoints');
        }

        return $this->render('admin/checkpoint/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Créer un point de contrôle',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_checkpoint_edit')]
    public function edit(Checkpoint $checkpoint, Request $request, EntityManagerInterface $em): Response
    {
        // Get currently assigned routes
        $assignedRoutes = [];
        foreach ($checkpoint->getRouteCheckpoints() as $rc) {
            $assignedRoutes[] = $rc->getRoute();
        }

        $form = $this->createForm(CheckpointType::class, $checkpoint, [
            'assigned_routes' => $assignedRoutes,
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Handle route assignments changes
            $selectedRoutes = $form->get('routes')->getData();
            $selectedRoutesArray = is_array($selectedRoutes) ? $selectedRoutes : $selectedRoutes->toArray();
            $selectedRouteIds = array_map(fn($r) => $r->getId(), $selectedRoutesArray);
            $currentRouteIds = array_map(fn($r) => $r->getId(), $assignedRoutes);

            // Remove from routes that are no longer selected
            foreach ($checkpoint->getRouteCheckpoints() as $rc) {
                if (!in_array($rc->getRoute()->getId(), $selectedRouteIds)) {
                    $em->remove($rc);
                }
            }

            // Add to newly selected routes
            foreach ($selectedRoutesArray as $route) {
                if (!in_array($route->getId(), $currentRouteIds)) {
                    // Calculate next order for this route
                    $maxOrder = 0;
                    foreach ($route->getRouteCheckpoints() as $rc) {
                        if ($rc->getSequenceOrder() > $maxOrder) {
                            $maxOrder = $rc->getSequenceOrder();
                        }
                    }

                    $routeCheckpoint = new RouteCheckpoint();
                    $routeCheckpoint->setRoute($route);
                    $routeCheckpoint->setCheckpoint($checkpoint);
                    $routeCheckpoint->setSequenceOrder($maxOrder + 1);
                    $em->persist($routeCheckpoint);
                }
            }

            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_checkpoints');
        }

        return $this->render('admin/checkpoint/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Modifier le point de contrôle',
        ]);
    }

    #[Route('/{id}/regenerate-qr', name: 'admin_checkpoint_regenerate_qr', methods: ['POST'])]
    public function regenerateQr(Checkpoint $checkpoint, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('regenerate_qr_'.$checkpoint->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $this->qrGenerator->generateAndSaveToken($checkpoint);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.qr_regenerated'));
        return $this->redirectToRoute('admin_checkpoints');
    }

    #[Route('/{id}/delete', name: 'admin_checkpoint_delete', methods: ['POST'])]
    public function delete(Checkpoint $checkpoint, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete_checkpoint_'.$checkpoint->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($checkpoint);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_checkpoints');
    }

    #[Route('/{id}/download-qr-single', name: 'admin_checkpoint_download_qr_single')]
    public function downloadQrSingle(Checkpoint $checkpoint): Response
    {
        if (!$checkpoint->getQrToken()) {
            $this->addFlash('danger', $this->translator->trans('flash.no_qr_code'));
            return $this->redirectToRoute('admin_checkpoints');
        }

        $pdf = $this->pdfGenerator->generateQrSingle($checkpoint);

        return new Response(
            $pdf,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="qr_%s.pdf"', $checkpoint->getIdentifier()),
            ]
        );
    }

    #[Route('/{id}/download-qr-instructions', name: 'admin_checkpoint_download_qr_instructions')]
    public function downloadQrInstructions(Checkpoint $checkpoint): Response
    {
        if (!$checkpoint->getQrToken()) {
            $this->addFlash('danger', $this->translator->trans('flash.no_qr_code'));
            return $this->redirectToRoute('admin_checkpoints');
        }

        $pdf = $this->pdfGenerator->generateQrWithInstructions($checkpoint);

        return new Response(
            $pdf,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="qr_instructions_%s.pdf"', $checkpoint->getIdentifier()),
            ]
        );
    }

    #[Route('/download-qr-sheet', name: 'admin_checkpoint_download_qr_sheet')]
    public function downloadQrSheet(CheckpointRepository $checkpointRepo): Response
    {
        $checkpoints = $checkpointRepo->findBy([], ['identifier' => 'ASC']);

        $pdf = $this->pdfGenerator->generateQrSheet($checkpoints);

        return new Response(
            $pdf,
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="qr_sheet_all_checkpoints.pdf"',
            ]
        );
    }
}
