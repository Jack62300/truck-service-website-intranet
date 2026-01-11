<?php

namespace App\Controller;

use App\Entity\ParkingSpot;
use App\Form\ParkingSpotAssignType;
use App\Repository\ParkingCounterRepository;
use App\Repository\ParkingSpotRepository;
use App\Service\ParkingCounterService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ParkingController extends AbstractController
{
    #[Route('/parking', name: 'parking_dashboard', methods: ['GET'])]
    public function dashboard(ParkingCounterService $parkingCounterService): Response
    {
        // CALCUL AUTOMATIQUE BASÉ SUR L'OCCUPATION RÉELLE
        $counters = $parkingCounterService->calculateCounters();
        $capacities = $parkingCounterService->getMaxCapacities();

        return $this->render('parking/dashboard.html.twig', [
            // CAPACITÉS MAXIMALES
            'capacite_totale' => $capacities['total'],
            'capacite_frigo' => $capacities['frigo'],
            'capacite_generales' => $capacities['generales'],

            // PLACES RESTANTES (CALCUL AUTO)
            'placesGenerales' => $counters['generales_restantes'],
            'frigoRestantes' => $counters['frigo_restantes'],

            // PLACES OCCUPÉES (CALCUL AUTO)
            'placesOccupees' => $counters['total_occupe'],
            'frigoOccupees' => $counters['frigo_occupees'],
            'generalesOccupees' => $counters['generales_occupees'],
            'calleesOccupees' => $counters['callees_occupees'], // Places d'urgence (bas-côté)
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
    public function clear(ParkingSpot $spot, EntityManagerInterface $em): Response
    {
        $spot->setPlate(null);
        $spot->setCompany(null);
        $spot->setIsCalle(false);
        $spot->touch();

        $em->persist($spot);
        $em->flush();

        return new JsonResponse(['ok' => true]);
    }
}
