<?php

namespace App\Controller\Admin;

use App\Entity\ParkingRate;
use App\Form\ParkingRateType;
use App\Repository\ParkingRateRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/parking-rates')]
#[IsGranted(Permission::QUICK_ACCESS_MANAGE)]
class ParkingRateController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ParkingRateRepository $repository,
    ) {
    }

    #[Route('', name: 'admin_parking_rate_index', methods: ['GET'])]
    public function index(): Response
    {
        $rates = $this->repository->findAllOrdered();

        return $this->render('admin/parking_rate/index.html.twig', [
            'rates' => $rates,
        ]);
    }

    #[Route('/new', name: 'admin_parking_rate_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $rate = new ParkingRate();
        $rate->setPosition($this->repository->getMaxPosition() + 1);

        $form = $this->createForm(ParkingRateType::class, $rate);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($rate);
            $this->entityManager->flush();

            $this->addFlash('success', 'parking_rate.flash.created');

            return $this->redirectToRoute('admin_parking_rate_index');
        }

        return $this->render('admin/parking_rate/form.html.twig', [
            'form' => $form,
            'rate' => $rate,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_parking_rate_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ParkingRate $rate): Response
    {
        $form = $this->createForm(ParkingRateType::class, $rate);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $rate->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            $this->addFlash('success', 'parking_rate.flash.updated');

            return $this->redirectToRoute('admin_parking_rate_index');
        }

        return $this->render('admin/parking_rate/form.html.twig', [
            'form' => $form,
            'rate' => $rate,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_parking_rate_delete', methods: ['POST'])]
    public function delete(Request $request, ParkingRate $rate): Response
    {
        if ($this->isCsrfTokenValid('delete' . $rate->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($rate);
            $this->entityManager->flush();

            $this->addFlash('success', 'parking_rate.flash.deleted');
        }

        return $this->redirectToRoute('admin_parking_rate_index');
    }

    #[Route('/{id}/toggle', name: 'admin_parking_rate_toggle', methods: ['POST'])]
    public function toggle(Request $request, ParkingRate $rate): Response
    {
        if ($this->isCsrfTokenValid('toggle' . $rate->getId(), $request->request->get('_token'))) {
            $rate->setIsActive(!$rate->isActive());
            $rate->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            $status = $rate->isActive() ? 'activated' : 'deactivated';
            $this->addFlash('success', 'parking_rate.flash.' . $status);
        }

        return $this->redirectToRoute('admin_parking_rate_index');
    }
}
