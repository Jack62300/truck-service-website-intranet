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
        ParkingCounterRepository $counterRepo,
        EntityManagerInterface $em
    ): Response {
        // LES 3 SEULS COMPTEURS MANUELS
        $placesGenerales = $counterRepo->getOrCreate('places_generales', 190);
        $frigoRestantes = $counterRepo->getOrCreate('frigo_restantes', 18);
        $placesUrgence = $counterRepo->getOrCreate('places_urgence', 0);

        $em->flush();

        // TOUT LE RESTE EST CALCULÉ AUTOMATIQUEMENT
        $totalGeneral = $placesGenerales->getValue() + $placesUrgence->getValue();
        $placesRestantes = $totalGeneral; // Pour l'instant égal au total
        $placesOccupees = 0; // À calculer plus tard si besoin
        $frigoOccupees = 0; // À calculer plus tard si besoin

        return $this->render('parking/dashboard.html.twig', [
            'placesGenerales' => $placesGenerales->getValue(),
            'frigoRestantes' => $frigoRestantes->getValue(),
            'placesUrgence' => $placesUrgence->getValue(),
            'totalGeneral' => $totalGeneral,
            'placesRestantes' => $placesRestantes,
            'placesOccupees' => $placesOccupees,
            'frigoOccupees' => $frigoOccupees,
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

    #[Route('/parking/counter/{key}/inc', name: 'parking_counter_inc', methods: ['POST'])]
    public function counterInc(
        string $key,
        ParkingCounterRepository $counterRepo,
        EntityManagerInterface $em
    ): Response {
        $c = $counterRepo->getOrCreate($key, 0);
        $c->inc();
        $em->flush();
        return new JsonResponse(['ok' => true, 'value' => $c->getValue()]);
    }

    #[Route('/parking/counter/{key}/dec', name: 'parking_counter_dec', methods: ['POST'])]
    public function counterDec(
        string $key,
        ParkingCounterRepository $counterRepo,
        EntityManagerInterface $em
    ): Response {
        $c = $counterRepo->getOrCreate($key, 0);
        $c->dec();
        $em->flush();
        return new JsonResponse(['ok' => true, 'value' => $c->getValue()]);
    }
}
