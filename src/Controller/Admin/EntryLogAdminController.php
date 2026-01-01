<?php

namespace App\Controller\Admin;

use App\Entity\EntryLog;
use App\Form\EntryLogType;
use App\Repository\EntryLogRepository;
use App\Service\EntryLogService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/entry-log')]
#[IsGranted('ROLE_ADMIN')]
class EntryLogAdminController extends AbstractController
{
    private const PER_PAGE = 20;

    #[Route('', name: 'admin_entry_log_index', methods: ['GET'])]
    public function index(Request $request, EntryLogRepository $repo): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = self::PER_PAGE;
        $offset = ($page - 1) * $limit;

        // ====== FILTRES (GET) ======
        $filterNom = trim((string) $request->query->get('nom', ''));
        $filterPrenom = trim((string) $request->query->get('prenom', ''));
        $filterPlaque = trim((string) $request->query->get('plaque', ''));
        $filterDate = trim((string) $request->query->get('date', '')); // YYYY-MM-DD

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
            } catch (\Exception $e) {
                // Si date invalide, on ignore le filtre date (pas d'erreur 500)
            }
        }

        // ====== PAGINATION ======
        $qb->setFirstResult($offset)
           ->setMaxResults($limit);

        $paginator = new Paginator($qb, true);
        $total = count($paginator);
        $totalPages = (int) max(1, ceil($total / $limit));

        return $this->render('admin/entry_log/index.html.twig', [
            'entries'      => $paginator,
            'currentPage'  => $page,
            'totalPages'   => $totalPages,
            'totalEntries' => $total,

            // valeurs pour réinjecter dans le formulaire + pagination
            'filters' => [
                'nom'    => $filterNom,
                'prenom' => $filterPrenom,
                'plaque' => $filterPlaque,
                'date'   => $filterDate,
            ],
        ]);
    }

    #[Route('/{id}', name: 'admin_entry_log_show', methods: ['GET'])]
    public function show(EntryLog $entry): Response
    {
        return $this->render('admin/entry_log/show.html.twig', [
            'entry' => $entry,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_entry_log_edit', methods: ['GET', 'POST'])]
    public function edit(
        EntryLog $entry,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(EntryLogType::class, $entry);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Entrée modifiée avec succès.');

            return $this->redirectToRoute('admin_entry_log_index');
        }

        return $this->render('admin/entry_log/edit.html.twig', [
            'form'  => $form->createView(),
            'entry' => $entry,
        ]);
    }

    #[Route('/{id}/force-exit', name: 'admin_entry_log_force_exit', methods: ['POST'])]
    public function forceExit(EntryLog $entry, EntryLogService $service): Response
    {
        if ($entry->isPresent()) {
            $service->markAsExit($entry, $entry->isBadgeVisiteur());
            $this->addFlash('warning', 'Sortie forcée par un administrateur.');
        }

        return $this->redirectToRoute('admin_entry_log_index');
    }
}
