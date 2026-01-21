<?php

namespace App\Controller\Admin;

use App\Entity\FireControlPoint;
use App\Entity\FireEquipment;
use App\Entity\FireEquipmentType;
use App\Form\FireControlPointFormType;
use App\Form\FireEquipmentType as FireEquipmentForm;
use App\Form\FireEquipmentTypeType;
use App\Repository\FireControlPointRepository;
use App\Entity\FireControl;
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
use Dompdf\Dompdf;
use Dompdf\Options;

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

    #[Route('/controls/export', name: 'admin_fire_controls_export', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_CREATE)]
    public function controlsExport(Request $request, FireControlRepository $repo): Response
    {
        $startDate = $request->query->get('start');
        $endDate = $request->query->get('end');

        if (!$startDate || !$endDate) {
            $this->addFlash('error', 'Veuillez sélectionner une plage de dates.');
            return $this->redirectToRoute('admin_fire_controls_index');
        }

        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate . ' 23:59:59');

        $controls = $repo->findByDateRange($start, $end);

        // Generate PDF
        $html = $this->renderView('admin/fire/controls/export_pdf.html.twig', [
            'controls' => $controls,
            'startDate' => $start,
            'endDate' => $end,
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'controles_incendie_' . $start->format('Y-m-d') . '_' . $end->format('Y-m-d') . '.pdf';

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    #[Route('/controls/{id}/pre-complaint', name: 'admin_fire_controls_pre_complaint', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_EQUIPMENT_CREATE)]
    public function controlsPreComplaint(FireControl $control): Response
    {
        // Generate PDF
        $html = $this->renderView('admin/fire/controls/pre_complaint_pdf.html.twig', [
            'control' => $control,
            'companyName' => 'TWV - Trans Vannes Voyageurs',
            'companyAddress' => 'À compléter',
            'companyPhone' => 'À compléter',
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'pre_plainte_' . $control->getEquipment()->getNumber() . '_' . $control->getControlledAt()->format('Y-m-d') . '.pdf';

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    // =========================================
    // POINTS DE CONTRÔLE
    // =========================================

    #[Route('/control-points', name: 'admin_fire_control_points_index', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function controlPointsIndex(
        FireControlPointRepository $pointRepo,
        FireEquipmentTypeRepository $typeRepo
    ): Response {
        // Group control points by type
        $types = $typeRepo->findAllOrdered();
        $pointsByType = [];

        foreach ($types as $type) {
            $points = $pointRepo->findByType($type);
            $pointsByType[$type->getId()] = [
                'type' => $type,
                'points' => $points,
            ];
        }

        return $this->render('admin/fire/control_points/index.html.twig', [
            'pointsByType' => $pointsByType,
            'types' => $types,
        ]);
    }

    #[Route('/control-points/new', name: 'admin_fire_control_points_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function controlPointsNew(Request $request, EntityManagerInterface $em): Response
    {
        $point = new FireControlPoint();
        $form = $this->createForm(FireControlPointFormType::class, $point);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($point);
            $em->flush();

            $this->addFlash('success', 'Point de contrôle créé avec succès.');
            return $this->redirectToRoute('admin_fire_control_points_index');
        }

        return $this->render('admin/fire/control_points/form.html.twig', [
            'form' => $form,
            'point' => $point,
        ]);
    }

    #[Route('/control-points/{id}/edit', name: 'admin_fire_control_points_edit', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function controlPointsEdit(Request $request, FireControlPoint $point, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FireControlPointFormType::class, $point);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Point de contrôle modifié avec succès.');
            return $this->redirectToRoute('admin_fire_control_points_index');
        }

        return $this->render('admin/fire/control_points/form.html.twig', [
            'form' => $form,
            'point' => $point,
        ]);
    }

    #[Route('/control-points/{id}/delete', name: 'admin_fire_control_points_delete', methods: ['POST'])]
    #[IsGranted(Permission::FIRE_TYPE_ADMIN)]
    public function controlPointsDelete(Request $request, FireControlPoint $point, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete'.$point->getId(), $request->request->get('_token'))) {
            $em->remove($point);
            $em->flush();

            $this->addFlash('success', 'Point de contrôle supprimé avec succès.');
        }

        return $this->redirectToRoute('admin_fire_control_points_index');
    }
}
