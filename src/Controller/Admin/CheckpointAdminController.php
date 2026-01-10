<?php

namespace App\Controller\Admin;

use App\Entity\Checkpoint;
use App\Form\CheckpointType;
use App\Repository\CheckpointRepository;
use App\Service\PatrolPdfGeneratorService;
use App\Service\QrCodeGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/checkpoints')]
#[IsGranted('ROLE_ADMIN')]
class CheckpointAdminController extends AbstractController
{
    public function __construct(
        private readonly QrCodeGeneratorService $qrGenerator,
        private readonly PatrolPdfGeneratorService $pdfGenerator
    ) {
    }

    #[Route('', name: 'admin_checkpoints')]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('admin/checkpoint/index.html.twig', [
            'checkpoints' => $em->getRepository(Checkpoint::class)->findBy([], ['identifier' => 'ASC']),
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

            $this->addFlash('success', 'Le point de contrôle a été créé avec succès.');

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
        $form = $this->createForm(CheckpointType::class, $checkpoint);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Point de contrôle modifié.');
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

        $this->addFlash('success', 'QR Code régénéré avec succès.');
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

        $this->addFlash('success', 'Point de contrôle supprimé.');
        return $this->redirectToRoute('admin_checkpoints');
    }

    #[Route('/{id}/download-qr-single', name: 'admin_checkpoint_download_qr_single')]
    public function downloadQrSingle(Checkpoint $checkpoint): Response
    {
        if (!$checkpoint->getQrToken()) {
            $this->addFlash('danger', 'Ce checkpoint n\'a pas de QR code généré.');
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
            $this->addFlash('danger', 'Ce checkpoint n\'a pas de QR code généré.');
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
