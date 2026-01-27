<?php

namespace App\Controller\Admin;

use App\Entity\BonIntervention;
use App\Form\BonInterventionType;
use App\Repository\BonInterventionRepository;
use App\Repository\SiteRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use App\Service\BonInterventionEmailService;
use App\Service\BonInterventionPdfService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/bons-intervention')]
#[IsGranted(Permission::BON_INTERVENTION_ADMIN)]
class BonInterventionAdminController extends AbstractController
{
    public function __construct(
        private TranslatorInterface $translator
    ) {}

    #[Route('', name: 'admin_bon_intervention_index', methods: ['GET'])]
    public function index(
        Request $request,
        BonInterventionRepository $repository,
        SiteRepository $siteRepository,
        UserRepository $userRepository
    ): Response {
        $query = trim((string) $request->query->get('q', ''));
        $status = $request->query->get('status');
        $interventionType = $request->query->get('type');
        $siteId = $request->query->get('site_id');
        $agentId = $request->query->get('agent_id');
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');
        $page = max(1, (int) $request->query->get('page', 1));

        $dateFromObj = $dateFrom ? new \DateTime($dateFrom) : null;
        $dateToObj = $dateTo ? new \DateTime($dateTo) : null;

        $data = $repository->searchPaginated(
            $query ?: null,
            $status ?: null,
            $interventionType ?: null,
            $siteId ? (int) $siteId : null,
            $agentId ? (int) $agentId : null,
            $dateFromObj,
            $dateToObj,
            $page,
            20
        );

        $statusCounts = $repository->countByStatus();
        $sites = $siteRepository->findAllActive();
        $agents = $userRepository->findBy(['isActive' => true], ['nom' => 'ASC', 'prenom' => 'ASC']);

        return $this->render('admin/bon_intervention/index.html.twig', [
            'bons' => $data['items'],
            'page' => $data['page'],
            'pages' => $data['pages'],
            'total' => $data['total'],
            'q' => $query,
            'status' => $status,
            'type' => $interventionType,
            'site_id' => $siteId,
            'agent_id' => $agentId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'statusCounts' => $statusCounts,
            'sites' => $sites,
            'agents' => $agents,
        ]);
    }

    #[Route('/new', name: 'admin_bon_intervention_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $bon = new BonIntervention();
        $form = $this->createForm(BonInterventionType::class, $bon, ['is_admin' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $bon->setCreatedBy($this->getUser());
            $bon->setStatus(BonIntervention::STATUS_COMPLETED);

            $em->persist($bon);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_bon_intervention_show', ['id' => $bon->getId()]);
        }

        return $this->render('admin/bon_intervention/form.html.twig', [
            'form' => $form->createView(),
            'bon' => $bon,
            'isNew' => true,
        ]);
    }

    #[Route('/{id}', name: 'admin_bon_intervention_show', methods: ['GET'])]
    public function show(BonIntervention $bon): Response
    {
        return $this->render('admin/bon_intervention/show.html.twig', [
            'bon' => $bon,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_bon_intervention_edit', methods: ['GET', 'POST'])]
    public function edit(BonIntervention $bon, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(BonInterventionType::class, $bon, ['is_admin' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_bon_intervention_show', ['id' => $bon->getId()]);
        }

        return $this->render('admin/bon_intervention/form.html.twig', [
            'form' => $form->createView(),
            'bon' => $bon,
            'isNew' => false,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_bon_intervention_delete', methods: ['POST'])]
    #[IsGranted(Permission::BON_INTERVENTION_ADMIN)]
    public function delete(
        BonIntervention $bon,
        Request $request,
        EntityManagerInterface $em,
        BonInterventionPdfService $pdfService
    ): Response {
        if (!$this->isCsrfTokenValid('delete_bon_' . $bon->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('admin_bon_intervention_index');
        }

        // Delete PDF file if exists
        $pdfService->deletePdf($bon);

        $em->remove($bon);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_bon_intervention_index');
    }

    #[Route('/{id}/pdf', name: 'admin_bon_intervention_pdf', methods: ['GET'])]
    public function pdf(BonIntervention $bon, BonInterventionPdfService $pdfService): Response
    {
        $pdfContent = $pdfService->generatePdf($bon);
        $filename = $pdfService->generateFilename($bon);

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="%s"', $filename),
        ]);
    }

    #[Route('/{id}/pdf/download', name: 'admin_bon_intervention_pdf_download', methods: ['GET'])]
    public function pdfDownload(BonIntervention $bon, BonInterventionPdfService $pdfService): Response
    {
        $pdfContent = $pdfService->generatePdf($bon);
        $filename = $pdfService->generateFilename($bon);

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }

    #[Route('/{id}/send', name: 'admin_bon_intervention_send', methods: ['POST'])]
    public function send(
        BonIntervention $bon,
        Request $request,
        BonInterventionEmailService $emailService
    ): Response {
        if (!$this->isCsrfTokenValid('send_bon_' . $bon->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('admin_bon_intervention_show', ['id' => $bon->getId()]);
        }

        $recipientEmail = trim((string) $request->request->get('recipient_email'));
        $ccEmails = trim((string) $request->request->get('cc_emails'));

        // Validate emails
        $errors = $emailService->validateEmails($recipientEmail, $ccEmails);
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
            return $this->redirectToRoute('admin_bon_intervention_show', ['id' => $bon->getId()]);
        }

        // Parse CC emails
        $ccEmailsArray = array_filter(array_map('trim', explode(',', $ccEmails)));

        // Send email
        if ($emailService->sendBonIntervention($bon, $recipientEmail, $ccEmailsArray)) {
            $this->addFlash('success', $this->translator->trans('flash.email_sent', ['%email%' => $recipientEmail]));
        } else {
            $this->addFlash('error', $this->translator->trans('flash.email_error'));
        }

        return $this->redirectToRoute('admin_bon_intervention_show', ['id' => $bon->getId()]);
    }
}
