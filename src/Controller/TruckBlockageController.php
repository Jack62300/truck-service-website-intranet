<?php

namespace App\Controller;

use App\Entity\TruckBlockage;
use App\Form\TruckBlockageType;
use App\Repository\BlockageTypeRepository;
use App\Repository\TruckBlockageRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/truck-blockages')]
#[IsGranted(Permission::TRUCK_BLOCKAGE_VIEW)]
class TruckBlockageController extends AbstractController
{
    #[Route('', name: 'truck_blockage_index', methods: ['GET'])]
    public function index(Request $request, TruckBlockageRepository $repo, BlockageTypeRepository $typeRepo): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = 20;
        $plate = $request->query->get('plate', '');
        $typeId = $request->query->get('type') ? (int) $request->query->get('type') : null;

        // Les admins voient tout, les utilisateurs seulement les ouverts
        $includeClosed = $this->isGranted(Permission::ADMIN_DASHBOARD);

        $blockages = $repo->findBlockagesWithPagination($page, $limit, $plate, $includeClosed, $typeId);
        $total = $repo->countBlockages($plate, $includeClosed, $typeId);
        $totalPages = ceil($total / $limit);

        return $this->render('truck_blockage/index.html.twig', [
            'blockages' => $blockages,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'plate' => $plate,
            'includeClosed' => $includeClosed,
            'blockageTypes' => $typeRepo->findAllActive(),
            'selectedType' => $typeId,
        ]);
    }

    #[Route('/new', name: 'truck_blockage_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $blockage = new TruckBlockage();
        $form = $this->createForm(TruckBlockageType::class, $blockage);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $blockage->setCreatedBy($this->getUser());
            $em->persist($blockage);
            $em->flush();

            $this->addFlash('success', 'Le blocage de camion a été enregistré avec succès.');
            return $this->redirectToRoute('truck_blockage_index');
        }

        return $this->render('truck_blockage/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/close', name: 'truck_blockage_close', methods: ['POST'])]
    public function close(Request $request, TruckBlockage $blockage, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('close_blockage_' . $blockage->getId(), $token)) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('truck_blockage_index');
        }

        if ($blockage->isClosed()) {
            $this->addFlash('warning', 'Ce blocage est déjà clôturé.');
            return $this->redirectToRoute('truck_blockage_index');
        }

        $blockage->close($this->getUser());
        $em->flush();

        $this->addFlash('success', 'Le blocage a été clôturé avec succès.');
        return $this->redirectToRoute('truck_blockage_index');
    }
}