<?php

namespace App\Controller\Admin;

use App\Entity\EntryLog;
use App\Entity\EntryType;
use App\Entity\EntryMotif;
use App\Form\EntryLogType;
use App\Repository\EntryLogRepository;
use App\Repository\EntryTypeRepository;
use App\Repository\EntryMotifRepository;
use App\Security\Permission;
use App\Service\EntryLogService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/entry-log')]
#[IsGranted(Permission::ENTRY_LOG_ADMIN)]
class EntryLogAdminController extends AbstractController
{
    private const PER_PAGE = 20;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    /* =======================================================
     * LISTE ENTRÉES / SORTIES
     * ======================================================= */

    #[Route('', name: 'admin_entry_log_index', methods: ['GET'])]
    public function index(Request $request, EntryLogRepository $repo): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = self::PER_PAGE;
        $offset = ($page - 1) * $limit;

        $filterNom = trim((string) $request->query->get('nom', ''));
        $filterPrenom = trim((string) $request->query->get('prenom', ''));
        $filterPlaque = trim((string) $request->query->get('plaque', ''));
        $filterDate = trim((string) $request->query->get('date', ''));

        $qb = $repo->createQueryBuilder('e')
            ->orderBy('e.dateEntree', 'DESC');

        if ($filterNom !== '') {
            $qb->andWhere('LOWER(e.nom) LIKE LOWER(:nom)')
               ->setParameter('nom', '%' . $filterNom . '%');
        }

        if ($filterPrenom !== '') {
            $qb->andWhere('LOWER(e.prenom) LIKE LOWER(:prenom)')
               ->setParameter('prenom', '%' . $filterPrenom . '%');
        }

        if ($filterPlaque !== '') {
            $qb->andWhere('LOWER(e.plaque) LIKE LOWER(:plaque)')
               ->setParameter('plaque', '%' . $filterPlaque . '%');
        }

        if ($filterDate !== '') {
            try {
                $start = new \DateTimeImmutable($filterDate . ' 00:00:00');
                $end   = new \DateTimeImmutable($filterDate . ' 23:59:59');

                $qb->andWhere('e.dateEntree BETWEEN :start AND :end')
                   ->setParameter('start', $start)
                   ->setParameter('end', $end);
            } catch (\Exception) {}
        }

        $qb->setFirstResult($offset)
           ->setMaxResults($limit);

        $paginator = new Paginator($qb, true);
        $total = count($paginator);

        return $this->render('admin/entry_log/index.html.twig', [
            'entries'      => $paginator,
            'currentPage'  => $page,
            'totalPages'   => (int) ceil($total / $limit),
            'totalEntries' => $total,
            'filters' => [
                'nom'    => $filterNom,
                'prenom' => $filterPrenom,
                'plaque' => $filterPlaque,
                'date'   => $filterDate,
            ],
        ]);
    }

    /* =======================================================
     * GESTION DES TYPES
     * ======================================================= */

    #[Route('/types', name: 'admin_entry_type_index', methods: ['GET','POST'])]
    public function manageTypes(
        Request $request,
        EntryTypeRepository $repo,
        EntityManagerInterface $em
    ): Response {
        if ($request->isMethod('POST')) {
            $name = trim((string) $request->request->get('name'));
            if ($name !== '') {
                $type = new EntryType();
                $type->setName($name);
                $em->persist($type);
                $em->flush();
            }
            return $this->redirectToRoute('admin_entry_type_index');
        }

        return $this->render('admin/entry_log/types.html.twig', [
            'types' => $repo->findAllOrdered(),
        ]);
    }

    /* =======================================================
     * GESTION DES MOTIFS
     * ======================================================= */

    #[Route('/motifs', name: 'admin_entry_motif_index', methods: ['GET','POST'])]
    public function manageMotifs(
        Request $request,
        EntryMotifRepository $repo,
        EntityManagerInterface $em
    ): Response {
        if ($request->isMethod('POST')) {
            $label = trim((string) $request->request->get('label'));
            if ($label !== '') {
                $motif = new EntryMotif();
                $motif->setLabel($label);
                $em->persist($motif);
                $em->flush();
            }
            return $this->redirectToRoute('admin_entry_motif_index');
        }

        return $this->render('admin/entry_log/motifs.html.twig', [
            'motifs' => $repo->findAllOrdered(),
        ]);
    }

    #[Route('/motifs/{id<\d+>}/delete', name: 'admin_entry_motif_delete', methods: ['POST'])]
    public function deleteMotif(
        EntryMotif $motif,
        EntryLogRepository $entryLogRepository,
        EntityManagerInterface $em
    ): Response {
        $count = $entryLogRepository->count(['motif' => $motif]);

        if ($count > 0) {
            $this->addFlash(
                'error',
                $this->translator->trans('flash.entry_motif.cannot_delete_in_use')
            );
            return $this->redirectToRoute('admin_entry_motif_index');
        }

        $em->remove($motif);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.entry_motif.deleted'));
        return $this->redirectToRoute('admin_entry_motif_index');
    }

    #[Route('/types/{id<\d+>}/delete', name: 'admin_entry_type_delete', methods: ['POST'])]
    public function deleteType(
        EntryType $type,
        EntryLogRepository $entryLogRepository,
        EntityManagerInterface $em
    ): Response {
        $count = $entryLogRepository->count(['typeEntree' => $type]);

        if ($count > 0) {
            $this->addFlash(
                'error',
                $this->translator->trans('flash.entry_type.cannot_delete_in_use')
            );
            return $this->redirectToRoute('admin_entry_type_index');
        }

        $em->remove($type);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.entry_type.deleted'));
        return $this->redirectToRoute('admin_entry_type_index');
    }

    /* =======================================================
     * ACTIONS SUR UNE ENTRÉE (ID NUMÉRIQUE UNIQUEMENT)
     * ======================================================= */

    #[Route('/{id<\d+>}', name: 'admin_entry_log_show', methods: ['GET'])]
    public function show(EntryLog $entry): Response
    {
        return $this->render('admin/entry_log/show.html.twig', [
            'entry' => $entry,
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'admin_entry_log_edit', methods: ['GET','POST'])]
    public function edit(
        EntryLog $entry,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(EntryLogType::class, $entry);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $this->translator->trans('flash.entry_log.updated'));
            return $this->redirectToRoute('admin_entry_log_index');
        }

        return $this->render('admin/entry_log/edit.html.twig', [
            'form'  => $form->createView(),
            'entry' => $entry,
        ]);
    }

    #[Route('/{id<\d+>}/force-exit', name: 'admin_entry_log_force_exit', methods: ['POST'])]
    public function forceExit(EntryLog $entry, EntryLogService $service): Response
    {
        if ($entry->isPresent()) {
            $service->markAsExit($entry, $entry->isBadgeVisiteur());
            $this->addFlash('warning', $this->translator->trans('flash.entry_log.force_exit'));
        }

        return $this->redirectToRoute('admin_entry_log_index');
    }
}
