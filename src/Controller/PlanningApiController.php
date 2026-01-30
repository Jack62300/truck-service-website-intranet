<?php

namespace App\Controller;

use App\Entity\PlanningShift;
use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use App\Repository\TimeOffRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/planning', name: 'api_planning_')]
class PlanningApiController extends AbstractController
{
    /**
     * Retourne tous les shifts pour une période (format FullCalendar)
     */
    #[Route('/events', name: 'events_legacy', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function getEvents(
        Request $request,
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo,
        UserRepository $userRepo
    ): JsonResponse {
        $start = $request->query->get('start');
        $end = $request->query->get('end');
        $agentId = $request->query->get('agent');

        if (!$start || !$end) {
            return $this->json(['error' => 'Missing start or end parameter'], Response::HTTP_BAD_REQUEST);
        }

        $startDt = new \DateTimeImmutable($start);
        $endDt = new \DateTimeImmutable($end);

        // Récupérer les shifts
        $shifts = $shiftRepo->findForPeriodWithAgents($startDt, $endDt);

        // Récupérer les congés approuvés
        $timeOffs = $timeOffRepo->findApprovedForPeriod($startDt, $endDt);

        $events = [];

        // Convertir les shifts en événements FullCalendar
        foreach ($shifts as $shift) {
            // Si un agent est filtré, ne montrer que ses shifts
            if ($agentId) {
                $filterAgent = $userRepo->find((int)$agentId);
                if ($filterAgent && !$shift->hasAgent($filterAgent)) {
                    continue;
                }
            }

            // Utiliser la couleur du premier agent, ou couleur par défaut si aucun agent
            $color = $shift->getAgentCount() > 0
                ? $shift->getAgents()->first()->getCalendarColor()
                : $this->getShiftColor($shift);

            $events[] = [
                'id' => 'shift-' . $shift->getId(),
                'title' => $shift->getPoste() . ' - ' . $shift->getAgentNames(),
                'start' => $shift->getStartAt()->format('c'),
                'end' => $shift->getEndAt()->format('c'),
                'backgroundColor' => $color,
                'borderColor' => $color,
                'extendedProps' => [
                    'type' => 'shift',
                    'shiftId' => $shift->getId(),
                    'site' => $shift->getSite(),
                    'poste' => $shift->getPoste(),
                    'statut' => $shift->getStatut(),
                    'agentCount' => $shift->getAgentCount(),
                    'agents' => array_map(fn(User $u) => [
                        'id' => $u->getId(),
                        'name' => $u->getPrenom() . ' ' . $u->getNom(),
                    ], $shift->getAgents()->toArray()),
                ],
            ];
        }

        // Convertir les congés en événements
        foreach ($timeOffs as $timeOff) {
            if ($agentId && $timeOff->getUser()->getId() !== (int)$agentId) {
                continue;
            }

            $events[] = [
                'id' => 'timeoff-' . $timeOff->getId(),
                'title' => '🏖️ ' . $timeOff->getUser()->getPrenom() . ' - ' . $timeOff->getTypeLabel(),
                'start' => $timeOff->getStartDate()->format('Y-m-d'),
                'end' => $timeOff->getEndDate()->modify('+1 day')->format('Y-m-d'), // FullCalendar end is exclusive
                'backgroundColor' => '#95a5a6',
                'borderColor' => '#7f8c8d',
                'display' => 'background',
                'extendedProps' => [
                    'type' => 'timeoff',
                    'timeOffId' => $timeOff->getId(),
                    'userId' => $timeOff->getUser()->getId(),
                    'timeOffType' => $timeOff->getType(),
                ],
            ];
        }

        return $this->json($events);
    }

    /**
     * Créer un nouveau shift via drag & drop
     */
    #[Route('/shifts', name: 'create_shift', methods: ['POST'])]
    #[IsGranted(Permission::PLANNING_EDIT)]
    public function createShift(Request $request, EntityManagerInterface $em, UserRepository $userRepo): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['start'], $data['end'], $data['site'], $data['poste'])) {
            return $this->json(['error' => 'Missing required fields'], Response::HTTP_BAD_REQUEST);
        }

        $shift = new PlanningShift();
        $shift->setStartAt(new \DateTimeImmutable($data['start']));
        $shift->setEndAt(new \DateTimeImmutable($data['end']));
        $shift->setSite($data['site']);
        $shift->setPoste($data['poste']);
        $shift->setStatut($data['statut'] ?? PlanningShift::STATUT_PREVU);
        $shift->setCommentaire($data['commentaire'] ?? null);
        $shift->setCreatedBy($this->getUser());

        // Ajouter les agents
        if (isset($data['agentIds']) && is_array($data['agentIds'])) {
            foreach ($data['agentIds'] as $agentId) {
                $agent = $userRepo->find($agentId);
                if ($agent) {
                    $shift->addAgent($agent);
                }
            }
        }

        if (!$shift->isValidRange()) {
            return $this->json(['error' => 'Invalid time range'], Response::HTTP_BAD_REQUEST);
        }

        $em->persist($shift);
        $em->flush();

        return $this->json([
            'success' => true,
            'shift' => [
                'id' => $shift->getId(),
                'title' => $shift->getPoste() . ' - ' . $shift->getAgentNames(),
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Mettre à jour un shift (drag & drop ou resize)
     */
    #[Route('/shifts/{id}', name: 'update_shift', methods: ['PUT', 'PATCH'])]
    #[IsGranted(Permission::PLANNING_EDIT)]
    public function updateShift(
        PlanningShift $shift,
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        PlanningShiftRepository $shiftRepo
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (isset($data['start'])) {
            $shift->setStartAt(new \DateTimeImmutable($data['start']));
        }

        if (isset($data['end'])) {
            $shift->setEndAt(new \DateTimeImmutable($data['end']));
        }

        if (isset($data['site'])) {
            $shift->setSite($data['site']);
        }

        if (isset($data['poste'])) {
            $shift->setPoste($data['poste']);
        }

        if (isset($data['statut'])) {
            $shift->setStatut($data['statut']);
        }

        if (isset($data['commentaire'])) {
            $shift->setCommentaire($data['commentaire']);
        }

        // Mettre à jour les agents
        if (isset($data['agentIds']) && is_array($data['agentIds'])) {
            // Retirer tous les agents existants
            foreach ($shift->getAgents()->toArray() as $agent) {
                $shift->removeAgent($agent);
            }

            // Ajouter les nouveaux agents
            foreach ($data['agentIds'] as $agentId) {
                $agent = $userRepo->find($agentId);
                if ($agent) {
                    // Vérifier les conflits
                    if ($shiftRepo->hasConflict($agent, $shift->getStartAt(), $shift->getEndAt(), $shift->getId())) {
                        return $this->json([
                            'error' => sprintf('Conflit d\'horaires pour %s', $agent->getPrenom()),
                        ], Response::HTTP_CONFLICT);
                    }
                    $shift->addAgent($agent);
                }
            }
        }

        if (!$shift->isValidRange()) {
            return $this->json(['error' => 'Invalid time range'], Response::HTTP_BAD_REQUEST);
        }

        $shift->setUpdatedBy($this->getUser());
        $em->flush();

        return $this->json([
            'success' => true,
            'shift' => [
                'id' => $shift->getId(),
                'title' => $shift->getPoste() . ' - ' . $shift->getAgentNames(),
            ],
        ]);
    }

    /**
     * Supprimer un shift
     */
    #[Route('/shifts/{id}', name: 'delete_shift', methods: ['DELETE'])]
    #[IsGranted(Permission::PLANNING_EDIT)]
    public function deleteShift(PlanningShift $shift, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($shift);
        $em->flush();

        return $this->json(['success' => true]);
    }

    /**
     * Récupérer les statistiques d'un agent pour un mois
     */
    #[Route('/stats/{userId}/{year}/{month}', name: 'stats', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function getStats(
        int $userId,
        int $year,
        int $month,
        UserRepository $userRepo,
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo
    ): JsonResponse {
        $user = $userRepo->find($userId);
        if (!$user) {
            return $this->json(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        // Seuls les admins/chefs ou l'utilisateur lui-même peuvent voir ses stats
        if (!$this->isGranted(Permission::PLANNING_VIEW_ALL) && $this->getUser()->getId() !== $userId) {
            return $this->json(['error' => 'Access denied'], Response::HTTP_FORBIDDEN);
        }

        $shiftStats = $shiftRepo->getMonthlyStats($user, $year, $month);
        $timeOffStats = $timeOffRepo->getStatsForUser($user, $year);

        return $this->json([
            'user' => [
                'id' => $user->getId(),
                'name' => $user->getPrenom() . ' ' . $user->getNom(),
            ],
            'period' => [
                'year' => $year,
                'month' => $month,
            ],
            'shifts' => $shiftStats,
            'timeOffs' => $timeOffStats,
        ]);
    }

    private function getShiftColor(PlanningShift $shift): string
    {
        return match ($shift->getStatut()) {
            PlanningShift::STATUT_CONFIRME => '#27ae60',
            PlanningShift::STATUT_ANNULE => '#e74c3c',
            default => '#3498db',
        };
    }
}
