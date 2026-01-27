<?php

namespace App\Controller;

use App\Entity\FireControl;
use App\Entity\FireControlPhoto;
use App\Entity\FireControlPoint;
use App\Entity\FireControlResult;
use App\Entity\FireEquipment;
use App\Entity\FireEquipmentType;
use App\Form\FireControlType;
use App\Repository\FireControlPointRepository;
use App\Repository\FireControlRepository;
use App\Repository\FireEquipmentRepository;
use App\Repository\FireEquipmentTypeRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/fire-control')]
class FireControlController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('', name: 'fire_control_index', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_CONTROL_VIEW)]
    public function index(
        FireEquipmentRepository $equipmentRepo,
        FireEquipmentTypeRepository $typeRepo,
        FireControlRepository $controlRepo
    ): Response {
        $equipments = $equipmentRepo->findAllActive();
        $types = $typeRepo->findAllActive();
        $todayControls = $controlRepo->findTodayControls();

        return $this->render('fire_control/index.html.twig', [
            'equipments' => $equipments,
            'todayHistory' => $todayControls,
            'types' => $types,
            'todayControlsCount' => count($todayControls),
            'todayAnomalies' => $controlRepo->countTodayAnomalies(),
            'totalEquipments' => count($equipments),
        ]);
    }

    #[Route('/equipment/{id}', name: 'fire_control_equipment', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::FIRE_CONTROL_CREATE)]
    public function controlEquipment(
        Request $request,
        FireEquipment $equipment,
        FireControlRepository $controlRepo,
        EntityManagerInterface $em
    ): Response {
        $control = new FireControl();
        $control->setEquipment($equipment);
        $control->setAgent($this->getUser());

        $form = $this->createForm(FireControlType::class, $control);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($control);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.fire_control_saved', [
                '%type%' => $equipment->getType()->getName(),
                '%number%' => $equipment->getNumber(),
            ]));

            return $this->redirectToRoute('fire_control_index');
        }

        return $this->render('fire_control/control.html.twig', [
            'equipment' => $equipment,
            'form' => $form,
            'recentControls' => $controlRepo->findByEquipment($equipment, 5),
        ]);
    }

    #[Route('/quick-control', name: 'fire_control_quick', methods: ['POST'])]
    #[IsGranted(Permission::FIRE_CONTROL_CREATE)]
    public function quickControl(
        Request $request,
        FireEquipmentRepository $equipmentRepo,
        FireControlPointRepository $pointRepo,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $equipmentId = $request->request->get('equipment_id');
        $status = $request->request->get('status', FireControl::STATUS_OK);
        $comment = $request->request->get('comment', '');

        if (!$this->isCsrfTokenValid('quick_control', $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('fire_control_index');
        }

        $equipment = $equipmentRepo->find($equipmentId);
        if (!$equipment) {
            $this->addFlash('error', $this->translator->trans('flash.equipment_not_found'));
            return $this->redirectToRoute('fire_control_index');
        }

        // Vérifier que le commentaire est obligatoire si anomalie ou HS
        if (in_array($status, [FireControl::STATUS_ANOMALY, FireControl::STATUS_OUT_OF_SERVICE], true) && empty(trim($comment))) {
            $this->addFlash('error', $this->translator->trans('flash.fire_control_comment_required'));
            return $this->redirectToRoute('fire_control_index');
        }

        $control = new FireControl();
        $control->setEquipment($equipment);
        $control->setAgent($this->getUser());
        $control->setStatus($status);
        $control->setComment($comment ?: null);

        // Handle checkpoint results
        $checkpointResults = $request->request->all('checkpoints');
        $checkpointComments = $request->request->all('checkpoint_comments');

        if (!empty($checkpointResults)) {
            foreach ($checkpointResults as $pointId => $isOk) {
                $point = $pointRepo->find($pointId);
                if ($point && $point->getType() === $equipment->getType()) {
                    $result = new FireControlResult();
                    $result->setControlPoint($point);
                    $result->setIsOk($isOk === '1' || $isOk === 'true');
                    if (isset($checkpointComments[$pointId]) && !empty($checkpointComments[$pointId])) {
                        $result->setComment($checkpointComments[$pointId]);
                    }
                    $control->addResult($result);
                }
            }
        }

        // Gérer les photos (max 3)
        $uploadedFiles = $request->files->get('photos', []);
        if (is_array($uploadedFiles)) {
            $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/fire_controls';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $photoCount = 0;
            foreach ($uploadedFiles as $uploadedFile) {
                if ($uploadedFile instanceof UploadedFile && $uploadedFile->isValid() && $photoCount < 3) {
                    $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $newFilename = $safeFilename . '-' . uniqid() . '.' . $uploadedFile->guessExtension();

                    $uploadedFile->move($uploadDir, $newFilename);

                    $photo = new FireControlPhoto();
                    $photo->setFilename($newFilename);
                    $photo->setOriginalName($uploadedFile->getClientOriginalName());
                    $control->addPhoto($photo);

                    $photoCount++;
                }
            }
        }

        $em->persist($control);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.fire_control_saved_with_status', [
            '%type%' => $equipment->getType()->getName(),
            '%number%' => $equipment->getNumber(),
            '%status%' => $control->getStatusLabel(),
        ]));

        return $this->redirectToRoute('fire_control_index');
    }

    #[Route('/history', name: 'fire_control_history', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_CONTROL_VIEW)]
    public function history(FireControlRepository $repo): Response
    {
        return $this->render('fire_control/history.html.twig', [
            'controls' => $repo->findByAgent($this->getUser(), 100),
        ]);
    }

    #[Route('/history/export', name: 'fire_control_history_export', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_CONTROL_VIEW)]
    public function historyExport(Request $request, FireControlRepository $repo): Response
    {
        $startDate = $request->query->get('start');
        $endDate = $request->query->get('end');

        if (!$startDate || !$endDate) {
            $this->addFlash('error', $this->translator->trans('flash.date_range_required'));
            return $this->redirectToRoute('fire_control_history');
        }

        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate . ' 23:59:59');

        $controls = $repo->findByAgentAndDateRange($this->getUser(), $start, $end);

        // Generate PDF
        $html = $this->renderView('fire_control/export_pdf.html.twig', [
            'controls' => $controls,
            'startDate' => $start,
            'endDate' => $end,
            'agent' => $this->getUser(),
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = 'mes_controles_incendie_' . $start->format('Y-m-d') . '_' . $end->format('Y-m-d') . '.pdf';

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    #[Route('/today', name: 'fire_control_today', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_CONTROL_VIEW)]
    public function today(FireControlRepository $repo): Response
    {
        return $this->render('fire_control/today.html.twig', [
            'controls' => $repo->findTodayControls(),
        ]);
    }

    #[Route('/api/checkpoints/{id}', name: 'fire_control_api_checkpoints', methods: ['GET'])]
    #[IsGranted(Permission::FIRE_CONTROL_VIEW)]
    public function getCheckpoints(FireEquipmentType $type, FireControlPointRepository $pointRepo): JsonResponse
    {
        $points = $pointRepo->findActiveByType($type);

        $data = [];
        foreach ($points as $point) {
            $data[] = [
                'id' => $point->getId(),
                'name' => $point->getName(),
                'description' => $point->getDescription(),
                'isRequired' => $point->isRequired(),
                'displayOrder' => $point->getDisplayOrder(),
            ];
        }

        return $this->json([
            'type' => [
                'id' => $type->getId(),
                'name' => $type->getName(),
            ],
            'checkpoints' => $data,
        ]);
    }
}
