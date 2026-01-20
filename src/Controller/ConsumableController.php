<?php

namespace App\Controller;

use App\Entity\Consumable;
use App\Entity\ConsumableLog;
use App\Form\ConsumableType;
use App\Form\ConsumableUsageType;
use App\Repository\ConsumableRepository;
use App\Repository\ConsumableLogRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/consumables')]
#[IsGranted(Permission::CONSUMABLE_VIEW)]
class ConsumableController extends AbstractController
{
    #[Route('', name: 'consumable_index', methods: ['GET'])]
    public function index(ConsumableRepository $repo, ConsumableLogRepository $logRepo): Response
    {
        $consumables = $repo->findActive();
        $lowStockItems = $repo->findLowStock();
        $recentLogs = $logRepo->findRecent(10);
        $stats = $repo->getGlobalStats();

        return $this->render('consumable/index.html.twig', [
            'consumables' => $consumables,
            'lowStockItems' => $lowStockItems,
            'recentLogs' => $recentLogs,
            'stats' => $stats,
        ]);
    }

    #[Route('/new', name: 'consumable_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::CONSUMABLE_CREATE)]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $consumable = new Consumable();
        $form = $this->createForm(ConsumableType::class, $consumable);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $consumable->setCreatedAt(new \DateTimeImmutable());
            $em->persist($consumable);
            $em->flush();

            $this->addFlash('success', 'Le consommable a été créé avec succès.');
            return $this->redirectToRoute('consumable_index');
        }

        return $this->render('consumable/form.html.twig', [
            'form' => $form,
            'consumable' => null,
            'title' => 'Nouveau consommable',
        ]);
    }

    #[Route('/{id}', name: 'consumable_show', methods: ['GET'])]
    public function show(Consumable $consumable, ConsumableLogRepository $logRepo): Response
    {
        $logs = $logRepo->findByConsumable($consumable, 50);
        $stats = $logRepo->getUsageStats($consumable);
        $usageByDay = $logRepo->getUsageByDay($consumable, 30);

        return $this->render('consumable/show.html.twig', [
            'consumable' => $consumable,
            'logs' => $logs,
            'stats' => $stats,
            'usageByDay' => $usageByDay,
        ]);
    }

    #[Route('/{id}/edit', name: 'consumable_edit', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::CONSUMABLE_EDIT)]
    public function edit(Request $request, Consumable $consumable, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ConsumableType::class, $consumable);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $consumable->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Le consommable a été modifié avec succès.');
            return $this->redirectToRoute('consumable_show', ['id' => $consumable->getId()]);
        }

        return $this->render('consumable/form.html.twig', [
            'form' => $form,
            'consumable' => $consumable,
            'title' => 'Modifier le consommable',
        ]);
    }

    #[Route('/{id}/usage', name: 'consumable_usage', methods: ['GET', 'POST'])]
    public function usage(Request $request, Consumable $consumable, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ConsumableUsageType::class, null, [
            'consumable' => $consumable,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $action = $data['action'];
            $quantity = (float) $data['quantity'];
            $note = $data['note'];

            // Créer le log
            $log = new ConsumableLog();
            $log->setConsumable($consumable);
            $log->setAction($action);
            $log->setQuantity((string) $quantity);
            $log->setStockBefore($consumable->getCurrentStock());
            $log->setAuthor($this->getUser());
            $log->setNote($note);

            // Calculer le nouveau stock
            $currentStock = (float) $consumable->getCurrentStock();
            $newStock = match ($action) {
                'usage' => $currentStock - $quantity,
                'restock' => $currentStock + $quantity,
                'adjustment' => $quantity,
                default => $currentStock,
            };

            // Vérifier que le stock ne devient pas négatif
            if ($newStock < 0) {
                $this->addFlash('danger', 'Opération impossible : le stock ne peut pas être négatif.');
                return $this->redirectToRoute('consumable_show', ['id' => $consumable->getId()]);
            }

            $log->setStockAfter((string) $newStock);
            $consumable->setCurrentStock((string) $newStock);
            $consumable->setUpdatedAt(new \DateTimeImmutable());

            $em->persist($log);
            $em->flush();

            $actionLabel = match ($action) {
                'usage' => 'L\'utilisation',
                'restock' => 'Le réapprovisionnement',
                'adjustment' => 'L\'ajustement',
                default => 'L\'opération',
            };

            $this->addFlash('success', "$actionLabel a été enregistrée avec succès.");
            return $this->redirectToRoute('consumable_show', ['id' => $consumable->getId()]);
        }

        return $this->render('consumable/usage.html.twig', [
            'form' => $form,
            'consumable' => $consumable,
        ]);
    }

    #[Route('/{id}/delete', name: 'consumable_delete', methods: ['POST'])]
    #[IsGranted(Permission::CONSUMABLE_DELETE)]
    public function delete(Request $request, Consumable $consumable, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_consumable_' . $consumable->getId(), $token)) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('consumable_index');
        }

        // Soft delete : on désactive au lieu de supprimer
        $consumable->setIsActive(false);
        $consumable->setUpdatedAt(new \DateTimeImmutable());
        $em->flush();

        $this->addFlash('success', 'Le consommable a été désactivé avec succès.');
        return $this->redirectToRoute('consumable_index');
    }

    #[Route('/export/pdf', name: 'consumable_export_pdf', methods: ['GET'])]
    public function exportPdf(ConsumableRepository $consumableRepo, ConsumableLogRepository $logRepo): Response
    {
        $consumables = $consumableRepo->findActive();
        $allLogs = $logRepo->findAllForExport();

        $html = $this->renderView('consumable/pdf.html.twig', [
            'consumables' => $consumables,
            'logs' => $allLogs,
            'generatedAt' => new \DateTimeImmutable(),
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'consommables_' . (new \DateTimeImmutable())->format('Y-m-d_His') . '.pdf';

        return new Response(
            $dompdf->output(),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]
        );
    }
}
