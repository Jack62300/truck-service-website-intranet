<?php

namespace App\Controller\Admin;

use App\Entity\ShiftConfiguration;
use App\Repository\ShiftConfigurationRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/shifts')]
#[IsGranted(Permission::ADMIN_SETTINGS)]
class ShiftConfigurationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ShiftConfigurationRepository $shiftRepo,
    ) {}

    #[Route('', name: 'admin_shift_config_index', methods: ['GET'])]
    public function index(): Response
    {
        // Initialise les postes par défaut si nécessaire
        $this->shiftRepo->initializeDefaults();

        $shifts = $this->shiftRepo->findAllIndexedByType();

        return $this->render('admin/shift_configuration/index.html.twig', [
            'shifts' => $shifts,
        ]);
    }

    #[Route('/update', name: 'admin_shift_config_update', methods: ['POST'])]
    public function update(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $shiftType = $data['shiftType'] ?? null;
        $startTime = $data['startTime'] ?? null;
        $endTime = $data['endTime'] ?? null;

        if (!$shiftType || !$startTime || !$endTime) {
            return $this->json(['success' => false, 'error' => 'Données manquantes'], 400);
        }

        $shift = $this->shiftRepo->findByType($shiftType);

        if (!$shift) {
            $shift = new ShiftConfiguration();
            $shift->setShiftType($shiftType);
            $shift->setLabel($shiftType === ShiftConfiguration::SHIFT_DAY ? 'Jour' : 'Nuit');
            $this->em->persist($shift);
        }

        try {
            $shift->setStartTime(new \DateTime($startTime));
            $shift->setEndTime(new \DateTime($endTime));
            $shift->setUpdatedAt(new \DateTime());
            $shift->setUpdatedBy($this->getUser());

            $this->em->flush();

            return $this->json([
                'success' => true,
                'shift' => [
                    'shiftType' => $shift->getShiftType(),
                    'label' => $shift->getLabel(),
                    'startTime' => $shift->getStartTimeFormatted(),
                    'endTime' => $shift->getEndTimeFormatted(),
                ],
            ]);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => 'Format d\'heure invalide'], 400);
        }
    }

    #[Route('/api/current', name: 'admin_shift_config_current', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function getCurrentShift(): JsonResponse
    {
        $this->shiftRepo->initializeDefaults();
        $currentShift = $this->shiftRepo->getCurrentShift();

        if (!$currentShift) {
            return $this->json(['success' => false, 'error' => 'Aucun poste trouvé']);
        }

        return $this->json([
            'success' => true,
            'shift' => [
                'shiftType' => $currentShift->getShiftType(),
                'label' => $currentShift->getLabel(),
                'startTime' => $currentShift->getStartTimeFormatted(),
                'endTime' => $currentShift->getEndTimeFormatted(),
                'icon' => $currentShift->getIcon(),
            ],
        ]);
    }

    #[Route('/api/all', name: 'admin_shift_config_all', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function getAllShifts(): JsonResponse
    {
        $this->shiftRepo->initializeDefaults();
        $shifts = $this->shiftRepo->findAll();

        $data = [];
        foreach ($shifts as $shift) {
            $data[] = [
                'shiftType' => $shift->getShiftType(),
                'label' => $shift->getLabel(),
                'startTime' => $shift->getStartTimeFormatted(),
                'endTime' => $shift->getEndTimeFormatted(),
                'icon' => $shift->getIcon(),
                'colorClass' => $shift->getColorClass(),
            ];
        }

        return $this->json(['success' => true, 'shifts' => $data]);
    }
}
