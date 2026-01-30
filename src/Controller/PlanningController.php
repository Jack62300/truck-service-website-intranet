<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/planning')]
class PlanningController extends AbstractController
{
    #[Route('', name: 'planning_calendar', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function index(UserRepository $userRepo): Response
    {
        // Managers: liste des agents
        $users = [];
        if ($this->isGranted(Permission::PLANNING_VIEW_ALL)) {
            $users = $userRepo->findBy(['isActive' => true], ['nom' => 'ASC']);
        }

        return $this->render('planning/calendar.html.twig', [
            'users' => $users,
        ]);
    }

    /**
     * API pour récupérer les événements du planning (format FullCalendar)
     */
    #[Route('/api/events', name: 'api_planning_events', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function getEvents(
        Request $request,
        PlanningShiftRepository $shiftRepo,
        UserRepository $userRepo
    ): JsonResponse {
        // Récupérer les paramètres de date
        $start = $request->query->get('start');
        $end = $request->query->get('end');
        $agentId = $request->query->get('agent');

        if (!$start || !$end) {
            return $this->json(['error' => 'Paramètres start et end requis'], 400);
        }

        try {
            $startDate = new \DateTimeImmutable($start);
            $endDate = new \DateTimeImmutable($end);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Format de date invalide'], 400);
        }

        /** @var User $currentUser */
        $currentUser = $this->getUser();

        // Filtrer par agent si spécifié et si l'utilisateur a les droits
        $agent = null;
        if ($agentId && $this->isGranted(Permission::PLANNING_VIEW_ALL)) {
            $agent = $userRepo->find($agentId);
        }

        // Si pas admin, ne voir que ses propres événements
        if (!$this->isGranted(Permission::PLANNING_VIEW_ALL)) {
            $agent = $currentUser;
        }

        // Récupérer les shifts
        if ($agent) {
            $shifts = $shiftRepo->findForAgentBetween($agent, $startDate, $endDate);
        } else {
            $shifts = $shiftRepo->findForPeriodWithAgents($startDate, $endDate);
        }

        // Convertir en format FullCalendar
        $events = [];
        foreach ($shifts as $shift) {
            $agentNames = [];
            foreach ($shift->getAgents() as $shiftAgent) {
                $agentNames[] = $shiftAgent->getPrenom() . ' ' . $shiftAgent->getNom();
            }

            $events[] = [
                'id' => 'shift-' . $shift->getId(),
                'title' => $shift->getSite() . ' - ' . $shift->getPoste(),
                'start' => $shift->getStartAt()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('c'),
                'end' => $shift->getEndAt()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('c'),
                'backgroundColor' => $this->getColorForStatus($shift->getStatut()),
                'borderColor' => $this->getColorForStatus($shift->getStatut()),
                'extendedProps' => [
                    'type' => 'shift',
                    'shiftId' => $shift->getId(),
                    'site' => $shift->getSite(),
                    'poste' => $shift->getPoste(),
                    'statut' => $shift->getStatut(),
                    'agentCount' => count($agentNames),
                    'agents' => array_map(fn(User $u) => [
                        'id' => $u->getId(),
                        'name' => $u->getPrenom() . ' ' . $u->getNom(),
                    ], $shift->getAgents()->toArray()),
                    'commentaire' => $shift->getCommentaire(),
                ],
            ];
        }

        return $this->json($events);
    }

    private function getColorForStatus(?string $statut): string
    {
        return match ($statut) {
            'confirme' => '#28a745',
            'en_attente' => '#ffc107',
            'annule' => '#dc3545',
            default => '#007bff',
        };
    }
}
