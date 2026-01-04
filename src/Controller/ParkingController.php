<?php

namespace App\Controller;

use App\Entity\ParkingSpot;
use App\Form\ParkingSpotAssignType;
use App\Repository\ParkingCounterRepository;
use App\Repository\ParkingSpotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ParkingController extends AbstractController
{
    #[Route('/parking', name: 'parking_dashboard', methods: ['GET'])]
    public function dashboard(
        ParkingSpotRepository $spotRepo,
        ParkingCounterRepository $counterRepo,
        EntityManagerInterface $em
    ): Response {
        // Emplacements groupés P1 / P2
        $grouped = $spotRepo->findAllGroupedByParking();

        // Totaux occupation (non frigo / frigo / global)
        $totals = $spotRepo->getTotals();

        // Comptage par compagnie
        $byCompany = $spotRepo->countOccupiedByCompany();

        // Compteur manuel : cales prêtées
        $calageCounter = $counterRepo->getOrCreate('calage', 0);

        // Comptage réel : cales utilisées sur les emplacements
        $calesUsed = $spotRepo->countCales();

        $em->flush();

        return $this->render('parking/dashboard.html.twig', [
            'p1' => $grouped['P1'],
            'p2' => $grouped['P2'],
            'totals' => $totals,
            'calage' => $calageCounter->getValue(),
            'calesUsed' => $calesUsed,
            'byCompany' => $byCompany,
        ]);
    }

    #[Route('/parking/spot/{id}/modal', name: 'parking_spot_modal', methods: ['GET'])]
    public function spotModal(ParkingSpot $spot): Response
    {
        $form = $this->createForm(ParkingSpotAssignType::class, $spot, [
            'action' => $this->generateUrl('parking_spot_assign', ['id' => $spot->getId()]),
            'method' => 'POST',
        ]);

        return $this->render('parking/_modal.html.twig', [
            'spot' => $spot,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/parking/spot/{id}/assign', name: 'parking_spot_assign', methods: ['POST'])]
    public function assign(
        ParkingSpot $spot,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(ParkingSpotAssignType::class, $spot);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $spot->touch();
            $em->flush();

            return new JsonResponse(['ok' => true]);
        }

        return $this->render('parking/_modal.html.twig', [
            'spot' => $spot,
            'form' => $form->createView(),
        ], new Response('', 422));
    }

    #[Route('/parking/spot/{id}/clear', name: 'parking_spot_clear', methods: ['POST'])]
    public function clear(
        ParkingSpot $spot,
        EntityManagerInterface $em
    ): Response {
        $spot->setPlate(null);
        $spot->setCompany(null);
        $spot->setIsCalle(false);
        $spot->touch();

        $em->flush();

        return new JsonResponse(['ok' => true]);
    }

    #[Route('/parking/counter/{key}/inc', name: 'parking_counter_inc', methods: ['POST'])]
    public function counterInc(
        string $key,
        ParkingCounterRepository $counterRepo,
        EntityManagerInterface $em
    ): Response {
        $counter = $counterRepo->getOrCreate($key, 0);
        $counter->inc();

        $em->flush();

        return new JsonResponse([
            'ok' => true,
            'value' => $counter->getValue(),
        ]);
    }

    #[Route('/parking/counter/{key}/dec', name: 'parking_counter_dec', methods: ['POST'])]
    public function counterDec(
        string $key,
        ParkingCounterRepository $counterRepo,
        EntityManagerInterface $em
    ): Response {
        $counter = $counterRepo->getOrCreate($key, 0);
        $counter->dec();

        $em->flush();

        return new JsonResponse([
            'ok' => true,
            'value' => $counter->getValue(),
        ]);
    }
}
