<?php

namespace App\Controller\Admin;

use App\Entity\FireEquipment;
use App\Entity\FireEquipmentType;
use App\Form\FireEquipmentType as FireEquipmentForm;
use App\Form\FireEquipmentTypeType;
use App\Repository\FireControlRepository;
use App\Repository\FireEquipmentRepository;
use App\Repository\FireEquipmentTypeRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/fire')]
class FireEquipmentAdminController extends AbstractController
{
    // =========================================
    // TYPES D'ÉQUIPEMENTS
    // =========================================

    #[Route('/types', name: 'admin_fire_types_index', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function typesIndex(FireEquipmentTypeRepository $repo): Response
    {
        return $this->render('admin/fire/types/index.html.twig', [
            'types' => $repo->findAllOrdered(),
        ]);
    }

    #[Route('/types/new', name: 'admin_fire_types_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function typesNew(Request $request, EntityManagerInterface $em): Response
    {
        $type = new FireEquipmentType();
        $form = $this->createForm(FireEquipmentTypeType::class, $type);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($type);
            $em->flush();

            $this->addFlash('success', 'Type d\'équipement créé avec succès.');
            return $this->redirectToRoute('admin_fire_types_index');
        }

        return $this->render('admin/fire/types/form.html.twig', [
            'form' => $form,
            'type' => $type,
        ]);
    }

    #[Route('/types/{id}/edit', name: 'admin_fire_types_edit', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function typesEdit(Request $request, FireEquipmentType $type, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FireEquipmentTypeType::class, $type);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Type d\'équipement modifié avec succès.');
            return $this->redirectToRoute('admin_fire_types_index');
        }

        return $this->render('admin/fire/types/form.html.twig', [
            'form' => $form,
            'type' => $type,
        ]);
    }

    #[Route('/types/{id}/delete', name: 'admin_fire_types_delete', methods: ['POST'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function typesDelete(Request $request, FireEquipmentType $type, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$type->getId(), $request->request->get('_token'))) {
            if ($type->getEquipments()->count() > 0) {
                $this->addFlash('error', 'Impossible de supprimer ce type, il est utilisé par des équipements.');
                return $this->redirectToRoute('admin_fire_types_index');
            }

            $em->remove($type);
            $em->flush();

            $this->addFlash('success', 'Type d\'équipement supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_fire_types_index');
    }

    // =========================================
    // ÉQUIPEMENTS
    // =========================================

    #[Route('/equipments', name: 'admin_fire_equipments_index', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_CREATE)]
    public function equipmentsIndex(
        FireEquipmentRepository $equipmentRepo,
        FireEquipmentTypeRepository $typeRepo
    ): Response {
        return $this->render('admin/fire/equipments/index.html.twig', [
            'equipments' => $equipmentRepo->findBy([], ['type' => 'ASC', 'sector' => 'ASC', 'number' => 'ASC']),
            'types' => $typeRepo->findAllActive(),
        ]);
    }

    #[Route('/equipments/new', name: 'admin_fire_equipments_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_CREATE)]
    public function equipmentsNew(Request $request, EntityManagerInterface $em): Response
    {
        $equipment = new FireEquipment();
        $form = $this->createForm(FireEquipmentForm::class, $equipment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($equipment);
            $em->flush();

            $this->addFlash('success', 'Équipement ajouté avec succès.');
            return $this->redirectToRoute('admin_fire_equipments_index');
        }

        return $this->render('admin/fire/equipments/form.html.twig', [
            'form' => $form,
            'equipment' => $equipment,
        ]);
    }

    #[Route('/equipments/{id}/edit', name: 'admin_fire_equipments_edit', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_EDIT)]
    public function equipmentsEdit(Request $request, FireEquipment $equipment, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FireEquipmentForm::class, $equipment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $equipment->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Équipement modifié avec succès.');
            return $this->redirectToRoute('admin_fire_equipments_index');
        }

        return $this->render('admin/fire/equipments/form.html.twig', [
            'form' => $form,
            'equipment' => $equipment,
        ]);
    }

    #[Route('/equipments/{id}/delete', name: 'admin_fire_equipments_delete', methods: ['POST'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_DELETE)]
    public function equipmentsDelete(Request $request, FireEquipment $equipment, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$equipment->getId(), $request->request->get('_token'))) {
            $em->remove($equipment);
            $em->flush();

            $this->addFlash('success', 'Équipement supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_fire_equipments_index');
    }

    // =========================================
    // HISTORIQUE DES CONTRÔLES
    // =========================================

    #[Route('/controls', name: 'admin_fire_controls_index', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_CREATE)]
    public function controlsIndex(FireControlRepository $repo): Response
    {
        return $this->render('admin/fire/controls/index.html.twig', [
            'controls' => $repo->findRecent(100),
            'todayCount' => $repo->countTodayControls(),
            'anomaliesCount' => $repo->countTodayAnomalies(),
        ]);
    }

    #[Route('/controls/anomalies', name: 'admin_fire_controls_anomalies', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_CREATE)]
    public function controlsAnomalies(FireControlRepository $repo): Response
    {
        return $this->render('admin/fire/controls/anomalies.html.twig', [
            'controls' => $repo->findWithAnomalies(100),
        ]);
    }
}
