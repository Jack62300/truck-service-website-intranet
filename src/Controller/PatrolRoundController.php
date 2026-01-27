<?php

namespace App\Controller;

use App\Entity\Checkpoint;
use App\Entity\CheckpointScan;
use App\Entity\RoundExecution;
use App\Entity\ScheduledRound;
use App\Entity\User;
use App\Repository\CheckpointRepository;
use App\Repository\RoundExecutionRepository;
use App\Repository\ScheduledRoundRepository;
use App\Security\Permission;
use App\Service\SecureFileUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/patrol')]
#[IsGranted(Permission::PATROL_VIEW)]
class PatrolRoundController extends AbstractController
{
    public function __construct(
        private readonly string $projectDir,
        private readonly RequestStack $requestStack,
        private readonly SecureFileUploadService $uploadService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('/rounds', name: 'patrol_rounds_list')]
    public function list(ScheduledRoundRepository $scheduledRoundRepo, RoundExecutionRepository $executionRepo): Response
    {
        // Récupère le secteur actuel depuis la session
        $currentSector = $this->requestStack->getSession()->get('current_sector', User::SECTOR_EXPLOITATION);

        // Récupère les rondes actives filtrées par secteur
        $qb = $scheduledRoundRepo->createQueryBuilder('sr')
            ->leftJoin('sr.route', 'r')
            ->addSelect('r')
            ->where('sr.isActive = :active')
            ->andWhere('r.isActive = :routeActive')
            ->setParameter('active', true)
            ->setParameter('routeActive', true)
            ->orderBy('sr.scheduledTime', 'ASC');

        // Filtre par secteur (les rondes sont accessibles si elles correspondent au secteur)
        if ($currentSector !== User::SECTOR_ADMINISTRATION) {
            $qb->andWhere('r.sector = :sector')
               ->setParameter('sector', $currentSector);
        }

        // Pour le secteur sécurité, on charge aussi les checkpoints et leurs clients
        if ($currentSector === User::SECTOR_SECURITE) {
            $qb->leftJoin('r.routeCheckpoints', 'rc')
               ->addSelect('rc')
               ->leftJoin('rc.checkpoint', 'cp')
               ->addSelect('cp')
               ->leftJoin('cp.client', 'cl')
               ->addSelect('cl');
        }

        $scheduledRounds = $qb->getQuery()->getResult();

        // Pour le secteur sécurité, groupe les rondes par client (récupéré depuis les checkpoints)
        $roundsByClient = [];
        if ($currentSector === User::SECTOR_SECURITE) {
            foreach ($scheduledRounds as $round) {
                // Récupère le client depuis le premier checkpoint du parcours
                $client = null;
                $routeCheckpoints = $round->getRoute()->getRouteCheckpoints();
                if ($routeCheckpoints->count() > 0) {
                    $firstCheckpoint = $routeCheckpoints->first()->getCheckpoint();
                    $client = $firstCheckpoint->getClient();
                }

                $clientName = $client ? $client->getName() : 'Sans client';
                $clientId = $client ? $client->getId() : 0;

                if (!isset($roundsByClient[$clientId])) {
                    $roundsByClient[$clientId] = [
                        'client' => $client,
                        'clientName' => $clientName,
                        'rounds' => [],
                    ];
                }
                $roundsByClient[$clientId]['rounds'][] = $round;
            }
            // Trie par nom de client (sans client en dernier)
            uasort($roundsByClient, fn($a, $b) =>
                $a['client'] === null ? 1 : ($b['client'] === null ? -1 : strcmp($a['clientName'], $b['clientName']))
            );
        }

        // Vérifie si l'utilisateur a une ronde en cours (avec eager loading)
        $ongoingExecution = $executionRepo->findInProgressForAgent($this->getUser());

        return $this->render('patrol/rounds_list.html.twig', [
            'scheduledRounds' => $scheduledRounds,
            'roundsByClient' => $roundsByClient,
            'ongoingExecution' => $ongoingExecution,
            'currentSector' => $currentSector,
        ]);
    }

    #[Route('/rounds/{id}/start', name: 'patrol_round_start')]
    public function start(ScheduledRound $scheduledRound, RoundExecutionRepository $executionRepo): Response
    {
        // Vérifie si la ronde est active
        if (!$scheduledRound->isActive() || !$scheduledRound->getRoute()->isActive()) {
            $this->addFlash('danger', $this->translator->trans('flash.patrol_round_inactive'));
            return $this->redirectToRoute('patrol_rounds_list');
        }

        // Vérifie si l'utilisateur a déjà une ronde en cours (n'importe laquelle)
        $existingExecution = $executionRepo->findInProgressForAgent($this->getUser());

        return $this->render('patrol/start.html.twig', [
            'scheduledRound' => $scheduledRound,
            'route' => $scheduledRound->getRoute(),
            'existingExecution' => $existingExecution,
        ]);
    }

    #[Route('/rounds/{id}/execute', name: 'patrol_round_execute', methods: ['POST'])]
    #[IsGranted(Permission::PATROL_START)]
    public function execute(ScheduledRound $scheduledRound, EntityManagerInterface $em, RoundExecutionRepository $executionRepo): Response
    {
        // Vérifie si la ronde est active
        if (!$scheduledRound->isActive() || !$scheduledRound->getRoute()->isActive()) {
            $this->addFlash('danger', $this->translator->trans('flash.patrol_round_inactive'));
            return $this->redirectToRoute('patrol_rounds_list');
        }

        // Vérifie si l'utilisateur a déjà une ronde en cours
        $existingExecution = $executionRepo->findInProgressForAgent($this->getUser());

        if ($existingExecution) {
            // Abandonne la ronde précédente
            $existingExecution->setStatus(RoundExecution::STATUS_ABANDONED);
            $existingExecution->setCompletedAt(new \DateTimeImmutable());
            $existingExecution->setNotes('Abandonnée automatiquement - Nouvelle ronde démarrée');
        }

        // Crée une nouvelle exécution de ronde
        $execution = new RoundExecution();
        $execution->setScheduledRound($scheduledRound);
        $execution->setRoute($scheduledRound->getRoute());
        $execution->setAgent($this->getUser());

        $em->persist($execution);
        $em->flush();

        return $this->redirectToRoute('patrol_round_scan', ['id' => $execution->getId()]);
    }

    #[Route('/execution/{id}/scan', name: 'patrol_round_scan')]
    public function scan(RoundExecution $execution): Response
    {
        // Vérifie que l'utilisateur est l'agent de cette exécution
        if ($execution->getAgent() !== $this->getUser()) {
            $this->addFlash('danger', $this->translator->trans('flash.unauthorized'));
            return $this->redirectToRoute('patrol_rounds_list');
        }

        // Vérifie que la ronde est en cours
        if (!$execution->isInProgress()) {
            $this->addFlash('info', $this->translator->trans('flash.patrol_round_already_finished'));
            return $this->redirectToRoute('patrol_round_summary', ['id' => $execution->getId()]);
        }

        // Récupère les checkpoints déjà scannés
        $scannedCheckpointIds = [];
        foreach ($execution->getScans() as $scan) {
            if ($scan->isValid()) {
                $scannedCheckpointIds[] = $scan->getCheckpoint()->getId();
            }
        }

        return $this->render('patrol/scan.html.twig', [
            'execution' => $execution,
            'route' => $execution->getRoute(),
            'scannedCheckpointIds' => $scannedCheckpointIds,
        ]);
    }

    #[Route('/execution/{id}/validate-qr', name: 'patrol_round_validate_qr', methods: ['POST'])]
    #[IsGranted(Permission::PATROL_CHECKPOINT)]
    public function validateQr(RoundExecution $execution, Request $request, CheckpointRepository $checkpointRepo): JsonResponse
    {
        // Vérifie que l'utilisateur est l'agent de cette exécution
        if ($execution->getAgent() !== $this->getUser()) {
            return $this->json(['success' => false, 'error' => 'Non autorisé'], 403);
        }

        // Vérifie que la ronde est en cours
        if (!$execution->isInProgress()) {
            return $this->json(['success' => false, 'error' => 'Ronde terminée'], 400);
        }

        $data = json_decode($request->getContent(), true);
        $qrData = $data['qrToken'] ?? null;

        if (!$qrData) {
            return $this->json(['success' => false, 'error' => 'QR Code invalide'], 400);
        }

        // Le QR code peut contenir soit le token directement, soit une URL complète
        // Format URL: https://domain.com/api/patrol/checkpoint/validate/{token}
        $qrToken = $qrData;
        if (preg_match('#/api/patrol/checkpoint/validate/(.+)$#', $qrData, $matches)) {
            $qrToken = urldecode($matches[1]);
        }

        // Cherche le checkpoint par son token QR
        $checkpoint = $checkpointRepo->findOneBy(['qrToken' => $qrToken]);

        if (!$checkpoint) {
            return $this->json(['success' => false, 'error' => 'QR Code non reconnu'], 404);
        }

        // Vérifie que ce checkpoint fait partie du parcours
        $routeCheckpoint = null;
        foreach ($execution->getRoute()->getRouteCheckpoints() as $rc) {
            if ($rc->getCheckpoint()->getId() === $checkpoint->getId()) {
                $routeCheckpoint = $rc;
                break;
            }
        }

        if (!$routeCheckpoint) {
            return $this->json([
                'success' => false,
                'error' => 'Ce point de contrôle ne fait pas partie de ce parcours'
            ], 400);
        }

        // Vérifie si déjà scanné
        foreach ($execution->getScans() as $scan) {
            if ($scan->getCheckpoint()->getId() === $checkpoint->getId() && $scan->isValid()) {
                return $this->json([
                    'success' => false,
                    'error' => 'Ce point a déjà été scanné',
                    'alreadyScanned' => true
                ], 400);
            }
        }

        return $this->json([
            'success' => true,
            'checkpoint' => [
                'id' => $checkpoint->getId(),
                'label' => $checkpoint->getLabel(),
                'identifier' => $checkpoint->getIdentifier(),
                'type' => $checkpoint->getType(),
                'typeLabel' => $checkpoint->getTypeLabel(),
                'instructions' => $checkpoint->getInstructions(),
                'sequenceOrder' => $routeCheckpoint->getSequenceOrder(),
            ],
            'routeCheckpointId' => $routeCheckpoint->getId(),
        ]);
    }

    #[Route('/execution/{id}/save-scan', name: 'patrol_round_save_scan', methods: ['POST'])]
    #[IsGranted(Permission::PATROL_CHECKPOINT)]
    public function saveScan(RoundExecution $execution, Request $request, EntityManagerInterface $em, CheckpointRepository $checkpointRepo): JsonResponse
    {
        // Vérifie que l'utilisateur est l'agent de cette exécution
        if ($execution->getAgent() !== $this->getUser()) {
            return $this->json(['success' => false, 'error' => 'Non autorisé'], 403);
        }

        // Vérifie que la ronde est en cours
        if (!$execution->isInProgress()) {
            return $this->json(['success' => false, 'error' => 'Ronde terminée'], 400);
        }

        $checkpointId = $request->request->get('checkpointId');
        $routeCheckpointId = $request->request->get('routeCheckpointId');
        $hasAnomaly = $request->request->get('hasAnomaly') === 'true';
        $anomalyDescription = $request->request->get('anomalyDescription');
        $latitude = $request->request->get('latitude');
        $longitude = $request->request->get('longitude');
        $accuracy = $request->request->get('accuracy');
        $photo = $request->files->get('photo');

        $checkpoint = $checkpointRepo->find($checkpointId);
        if (!$checkpoint) {
            return $this->json(['success' => false, 'error' => 'Checkpoint non trouvé'], 404);
        }

        // Trouve le RouteCheckpoint
        $routeCheckpoint = null;
        foreach ($execution->getRoute()->getRouteCheckpoints() as $rc) {
            if ($rc->getId() == $routeCheckpointId) {
                $routeCheckpoint = $rc;
                break;
            }
        }

        // Crée le scan
        $scan = new CheckpointScan();
        $scan->setRoundExecution($execution);
        $scan->setCheckpoint($checkpoint);
        $scan->setRouteCheckpoint($routeCheckpoint);
        $scan->setHasAnomaly($hasAnomaly);
        $scan->setAnomalyDescription($anomalyDescription);

        if ($latitude && $longitude) {
            $scan->setLatitude($latitude);
            $scan->setLongitude($longitude);
            $scan->setAccuracy($accuracy ? (int)$accuracy : null);
        }

        // Gère l'upload de la photo avec le service sécurisé
        if ($photo) {
            try {
                $filename = $this->uploadService->uploadImage($photo, 'patrol_scans');
                $scan->setPhotoFilename($filename);
            } catch (\Exception $e) {
                return $this->json(['success' => false, 'error' => 'Erreur upload photo: ' . $e->getMessage()], 400);
            }
        }

        $em->persist($scan);
        $em->flush();

        // Calcule la progression
        $scannedCount = $execution->getScannedCheckpointCount();
        $totalCount = $execution->getTotalCheckpointCount();
        $percentage = $execution->getCompletionPercentage();
        $isComplete = $scannedCount >= $totalCount;

        return $this->json([
            'success' => true,
            'scanId' => $scan->getId(),
            'progress' => [
                'scanned' => $scannedCount,
                'total' => $totalCount,
                'percentage' => $percentage,
                'isComplete' => $isComplete,
            ],
        ]);
    }

    #[Route('/execution/{id}/complete', name: 'patrol_round_complete', methods: ['POST'])]
    public function complete(RoundExecution $execution, Request $request, EntityManagerInterface $em): JsonResponse
    {
        // Vérifie que l'utilisateur est l'agent de cette exécution
        if ($execution->getAgent() !== $this->getUser()) {
            return $this->json(['success' => false, 'error' => 'Non autorisé'], 403);
        }

        // Vérifie que la ronde est en cours
        if (!$execution->isInProgress()) {
            return $this->json(['success' => false, 'error' => 'Ronde déjà terminée'], 400);
        }

        $data = json_decode($request->getContent(), true);
        $notes = $data['notes'] ?? null;
        $signatureData = $data['signature'] ?? null;

        $execution->setStatus(RoundExecution::STATUS_COMPLETED);
        $execution->setCompletedAt(new \DateTimeImmutable());
        $execution->setNotes($notes);
        $execution->setSignatureData($signatureData);

        $em->flush();

        return $this->json([
            'success' => true,
            'redirectUrl' => $this->generateUrl('patrol_round_summary', ['id' => $execution->getId()]),
        ]);
    }

    #[Route('/execution/{id}/abandon', name: 'patrol_round_abandon', methods: ['POST'])]
    public function abandon(RoundExecution $execution, Request $request, EntityManagerInterface $em): Response
    {
        // Vérifie que l'utilisateur est l'agent de cette exécution
        if ($execution->getAgent() !== $this->getUser()) {
            $this->addFlash('danger', $this->translator->trans('flash.unauthorized'));
            return $this->redirectToRoute('patrol_rounds_list');
        }

        if ($execution->isInProgress()) {
            $execution->setStatus(RoundExecution::STATUS_ABANDONED);
            $execution->setCompletedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('warning', $this->translator->trans('flash.patrol_round_abandoned'));
        }

        return $this->redirectToRoute('patrol_rounds_list');
    }

    #[Route('/execution/{id}/summary', name: 'patrol_round_summary')]
    public function summary(RoundExecution $execution): Response
    {
        // Vérifie que l'utilisateur est l'agent de cette exécution
        if ($execution->getAgent() !== $this->getUser()) {
            $this->addFlash('danger', $this->translator->trans('flash.unauthorized'));
            return $this->redirectToRoute('patrol_rounds_list');
        }

        return $this->render('patrol/summary.html.twig', [
            'execution' => $execution,
            'route' => $execution->getRoute(),
        ]);
    }
}
