<?php

namespace App\Controller\Admin;

use App\Entity\NicolinCount;
use App\Form\NicolinCountType;
use App\Form\NicolinTotalType;
use App\Repository\NicolinCountRepository;
use App\Security\Permission;
use App\Service\ActionLoggerService;
use App\Service\NicolinCountPdfService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/nicolin')]
#[IsGranted(Permission::NICOLIN_VIEW)]
class NicolinCountAdminController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private NicolinCountRepository $repository,
        private ActionLoggerService $actionLogger,
        private NicolinCountPdfService $pdfService,
        private TranslatorInterface $translator
    ) {}

    #[Route('', name: 'admin_nicolin_count_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $year = $request->query->getInt('year', (int) date('Y'));
        $week = $request->query->get('week');
        $status = $request->query->get('status');

        $qb = $this->repository->createQueryBuilder('n')
            ->where('n.year = :year')
            ->setParameter('year', $year)
            ->orderBy('n.week', 'DESC')
            ->addOrderBy('n.createdAt', 'DESC');

        if ($week) {
            $qb->andWhere('n.week = :week')
               ->setParameter('week', (int) $week);
        }

        if ($status) {
            $qb->andWhere('n.status = :status')
               ->setParameter('status', $status);
        }

        $counts = $qb->getQuery()->getResult();

        $availableYears = $this->repository->findAvailableYears();
        if (!in_array($year, $availableYears)) {
            $availableYears[] = $year;
            rsort($availableYears);
        }

        $stats = $this->repository->getStats();

        return $this->render('admin/nicolin_count/index.html.twig', [
            'counts' => $counts,
            'currentYear' => $year,
            'currentWeek' => $week,
            'currentStatus' => $status,
            'availableYears' => $availableYears,
            'stats' => $stats,
        ]);
    }

    #[Route('/new', name: 'admin_nicolin_count_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $count = new NicolinCount();
        $count->setCreatedBy($this->getUser());

        $form = $this->createForm(NicolinCountType::class, $count);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $count->calculateTotalInternal();

            $this->em->persist($count);
            $this->em->flush();

            $this->actionLogger->log(
                'nicolin_count_created',
                sprintf('Comptage Nicolin créé - Semaine %d/%d', $count->getWeek(), $count->getYear()),
                'NicolinCount',
                $count->getId(),
                json_encode([
                    'week' => $count->getWeek(),
                    'year' => $count->getYear(),
                    'totalInternal' => $count->getTotalInternal(),
                ])
            );

            $this->addFlash('success', $this->translator->trans('flash.created'));

            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        return $this->render('admin/nicolin_count/new.html.twig', [
            'form' => $form,
            'count' => $count,
        ]);
    }

    #[Route('/{id}', name: 'admin_nicolin_count_show', methods: ['GET'])]
    public function show(NicolinCount $count): Response
    {
        return $this->render('admin/nicolin_count/show.html.twig', [
            'count' => $count,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_nicolin_count_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, NicolinCount $count): Response
    {
        if (!$count->canEdit()) {
            $this->addFlash('error', $this->translator->trans('flash.cannot_edit'));
            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        $form = $this->createForm(NicolinCountType::class, $count);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $count->calculateTotalInternal();

            $this->em->flush();

            $this->actionLogger->log(
                'nicolin_count_updated',
                sprintf('Comptage Nicolin modifié - Semaine %d/%d', $count->getWeek(), $count->getYear()),
                'NicolinCount',
                $count->getId(),
                json_encode([
                    'week' => $count->getWeek(),
                    'year' => $count->getYear(),
                    'totalInternal' => $count->getTotalInternal(),
                ])
            );

            $this->addFlash('success', $this->translator->trans('flash.updated'));

            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        return $this->render('admin/nicolin_count/edit.html.twig', [
            'form' => $form,
            'count' => $count,
        ]);
    }

    #[Route('/{id}/validate', name: 'admin_nicolin_count_validate', methods: ['POST'])]
    public function validate(Request $request, NicolinCount $count): Response
    {
        if (!$this->isCsrfTokenValid('validate_' . $count->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (!$count->isDraft()) {
            $this->addFlash('error', $this->translator->trans('flash.already_validated'));
            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        $count->validate($this->getUser());
        $this->em->flush();

        $this->actionLogger->log(
            'nicolin_count_validated',
            sprintf('Comptage Nicolin validé - Semaine %d/%d', $count->getWeek(), $count->getYear()),
            'NicolinCount',
            $count->getId(),
            json_encode([
                'week' => $count->getWeek(),
                'year' => $count->getYear(),
                'totalInternal' => $count->getTotalInternal(),
                'validatedBy' => $this->getUser()->getPrenom() . ' ' . $this->getUser()->getNom(),
            ])
        );

        $this->addFlash('success', $this->translator->trans('flash.validated'));

        return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
    }

    #[Route('/{id}/nicolin-total', name: 'admin_nicolin_count_nicolin_total', methods: ['GET', 'POST'])]
    public function addNicolinTotal(Request $request, NicolinCount $count): Response
    {
        if (!$count->canAddNicolinTotal()) {
            $this->addFlash('error', $this->translator->trans('flash.cannot_add_total'));
            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        $form = $this->createForm(NicolinTotalType::class, $count);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $count->calculateDifference();

            $this->em->flush();

            $this->actionLogger->log(
                'nicolin_count_total_added',
                sprintf('Total Nicolin ajouté - Semaine %d/%d: %d containers', $count->getWeek(), $count->getYear(), $count->getTotalNicolin()),
                'NicolinCount',
                $count->getId(),
                json_encode([
                    'week' => $count->getWeek(),
                    'year' => $count->getYear(),
                    'totalInternal' => $count->getTotalInternal(),
                    'totalNicolin' => $count->getTotalNicolin(),
                    'difference' => $count->getDifference(),
                ])
            );

            $this->addFlash('success', $this->translator->trans('flash.total_saved'));

            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        return $this->render('admin/nicolin_count/nicolin_total.html.twig', [
            'form' => $form,
            'count' => $count,
        ]);
    }

    #[Route('/{id}/complete', name: 'admin_nicolin_count_complete', methods: ['POST'])]
    public function complete(Request $request, NicolinCount $count): Response
    {
        if (!$this->isCsrfTokenValid('complete_' . $count->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (!$count->canComplete()) {
            $this->addFlash('error', $this->translator->trans('flash.cannot_complete'));
            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        $count->complete($this->getUser());
        $this->em->flush();

        $this->actionLogger->log(
            'nicolin_count_completed',
            sprintf('Comptage Nicolin complété - Semaine %d/%d', $count->getWeek(), $count->getYear()),
            'NicolinCount',
            $count->getId(),
            json_encode([
                'week' => $count->getWeek(),
                'year' => $count->getYear(),
                'totalInternal' => $count->getTotalInternal(),
                'totalNicolin' => $count->getTotalNicolin(),
                'difference' => $count->getDifference(),
                'completedBy' => $this->getUser()->getPrenom() . ' ' . $this->getUser()->getNom(),
            ])
        );

        $this->addFlash('success', $this->translator->trans('flash.completed'));

        return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
    }

    #[Route('/{id}/pdf', name: 'admin_nicolin_count_pdf', methods: ['GET'])]
    public function downloadPdf(NicolinCount $count): Response
    {
        $pdf = $this->pdfService->generatePdf($count);
        $filename = $this->pdfService->generateFilename($count);

        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_nicolin_count_delete', methods: ['POST'])]
    public function delete(Request $request, NicolinCount $count): Response
    {
        if (!$this->isCsrfTokenValid('delete_' . $count->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($count->isCompleted()) {
            $this->addFlash('error', $this->translator->trans('flash.cannot_delete_completed'));
            return $this->redirectToRoute('admin_nicolin_count_show', ['id' => $count->getId()]);
        }

        $week = $count->getWeek();
        $year = $count->getYear();

        $this->em->remove($count);
        $this->em->flush();

        $this->actionLogger->log(
            'nicolin_count_deleted',
            sprintf('Comptage Nicolin supprimé - Semaine %d/%d', $week, $year),
            'NicolinCount',
            null,
            json_encode([
                'week' => $week,
                'year' => $year,
            ])
        );

        $this->addFlash('success', $this->translator->trans('flash.deleted'));

        return $this->redirectToRoute('admin_nicolin_count_index');
    }
}
