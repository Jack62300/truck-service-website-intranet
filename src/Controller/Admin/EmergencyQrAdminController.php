<?php

namespace App\Controller\Admin;

use App\Entity\EmergencyQrCode;
use App\Form\EmergencyQrCodeType;
use App\Repository\EmergencyQrCodeRepository;
use App\Security\Permission;
use App\Service\EmergencyQrCodeService;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/emergency-qr')]
#[IsGranted(Permission::EMERGENCY_QR_ADMIN)]
class EmergencyQrAdminController extends AbstractController
{
    #[Route('', name: 'admin_emergency_qr')]
    public function index(EmergencyQrCodeRepository $repo, EmergencyQrCodeService $qrService): Response
    {
        $qrCodes = $repo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/emergency_qr/index.html.twig', [
            'qrCodes' => $qrCodes,
            'qrService' => $qrService,
        ]);
    }

    #[Route('/new', name: 'admin_emergency_qr_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        EmergencyQrCodeService $qrService
    ): Response {
        $qrCode = new EmergencyQrCode();
        $qrCode->setIsActive(true);

        $form = $this->createForm(EmergencyQrCodeType::class, $qrCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $qrCode->setCreatedBy($this->getUser());
            $em->persist($qrCode);
            $em->flush();

            // Generate and save token (needs ID first)
            $qrService->generateAndSaveToken($qrCode);
            $em->flush();

            $this->addFlash('success', 'QR Code d\'urgence créé avec succès.');
            return $this->redirectToRoute('admin_emergency_qr');
        }

        return $this->render('admin/emergency_qr/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Créer un QR Code d\'urgence',
            'qrCode' => null,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_emergency_qr_edit', methods: ['GET', 'POST'])]
    public function edit(
        EmergencyQrCode $qrCode,
        Request $request,
        EntityManagerInterface $em,
        EmergencyQrCodeService $qrService
    ): Response {
        $form = $this->createForm(EmergencyQrCodeType::class, $qrCode);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'QR Code modifié.');
            return $this->redirectToRoute('admin_emergency_qr');
        }

        return $this->render('admin/emergency_qr/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Modifier le QR Code d\'urgence',
            'qrCode' => $qrCode,
            'qrService' => $qrService,
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_emergency_qr_toggle', methods: ['POST'])]
    public function toggle(
        EmergencyQrCode $qrCode,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('toggle_' . $qrCode->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $qrCode->setIsActive(!$qrCode->isActive());
        $em->flush();

        $status = $qrCode->isActive() ? 'activé' : 'désactivé';
        $this->addFlash('success', "QR Code {$status}.");

        return $this->redirectToRoute('admin_emergency_qr');
    }

    #[Route('/{id}/regenerate', name: 'admin_emergency_qr_regenerate', methods: ['POST'])]
    public function regenerate(
        EmergencyQrCode $qrCode,
        Request $request,
        EntityManagerInterface $em,
        EmergencyQrCodeService $qrService
    ): Response {
        if (!$this->isCsrfTokenValid('regenerate_' . $qrCode->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $qrService->generateAndSaveToken($qrCode);
        $em->flush();

        $this->addFlash('success', 'QR Code régénéré avec succès. Attention: l\'ancien QR code ne fonctionnera plus !');
        return $this->redirectToRoute('admin_emergency_qr');
    }

    #[Route('/{id}/download-pdf', name: 'admin_emergency_qr_download_pdf')]
    public function downloadPdf(
        EmergencyQrCode $qrCode,
        EmergencyQrCodeService $qrService,
        Pdf $pdf
    ): Response {
        $qrImage = $qrService->generateQrCodeImage($qrCode, 400);

        $html = $this->renderView('emergency_qr/pdf/qr_code.html.twig', [
            'qrCode' => $qrCode,
            'qrImage' => $qrImage,
        ]);

        $pdfContent = $pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'page-size' => 'A4',
            'margin-top' => 20,
            'margin-bottom' => 20,
            'margin-left' => 20,
            'margin-right' => 20,
        ]);

        $filename = sprintf('qr_urgence_%s.pdf', preg_replace('/[^a-zA-Z0-9]/', '_', $qrCode->getName()));

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_emergency_qr_delete', methods: ['POST'])]
    public function delete(
        EmergencyQrCode $qrCode,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('delete_' . $qrCode->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($qrCode);
        $em->flush();

        $this->addFlash('success', 'QR Code supprimé.');
        return $this->redirectToRoute('admin_emergency_qr');
    }
}
