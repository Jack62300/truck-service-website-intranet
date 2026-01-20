<?php

namespace App\Controller;

use App\Entity\PlanningShift;
use App\Form\PlanningShiftType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(Permission::PLANNING_EDIT)]
class PlanningShiftModalController extends AbstractController
{
    #[Route('/planning/shift/{id}/modal', name: 'planning_shift_modal', methods: ['GET'])]
    public function modal(PlanningShift $shift): Response
    {
        return $this->render('planning/_shift_modal.html.twig', [
            'shift' => $shift,
        ]);
    }

    #[Route('/planning/shift/{id}/update', name: 'planning_shift_update_ajax', methods: ['POST'])]
    public function update(
        Request $request,
        PlanningShift $shift,
        EntityManagerInterface $em
    ): JsonResponse {
        $form = $this->createForm(
            PlanningShiftType::class,
            $shift,
            ['csrf_protection' => false] // 👈 AJAX
        );
        $form->submit(json_decode($request->getContent(), true));

        if (!$form->isValid()) {
            return $this->json([
                'ok' => false,
                'errors' => (string) $form->getErrors(true, false),
            ], 400);
        }

        $em->flush();

        return $this->json(['ok' => true]);
    }
}
