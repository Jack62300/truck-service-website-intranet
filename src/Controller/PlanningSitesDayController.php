<?php

namespace App\Controller;

use App\Repository\PlanningShiftRepository;
use App\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;

class PlanningSitesDayController extends AbstractController
{
    #[Route('/planning/sites/day', name: 'planning_sites_day', methods: ['GET'])]
    public function day(Request $request): Response
    {
        // date=YYYY-MM-DD
        $dateStr = $request->query->get('date') ?: (new \DateTimeImmutable('today'))->format('Y-m-d');
        $site = trim((string) $request->query->get('site', ''));

        return $this->render('planning/sites_day.html.twig', [
            'date' => $dateStr,
            'site' => $site,
            'isAdmin' => $this->isGranted(Permission::PLANNING_VIEW_ALL),
        ]);
    }

   #[Route('/planning/sites/day/events', name: 'planning_sites_day_events', methods: ['GET'])]
    public function events(
        Request $request,
        PlanningShiftRepository $repo,
        Security $security
    ): JsonResponse {
        $dateStr = $request->query->get('date') ?: (new \DateTimeImmutable('today'))->format('Y-m-d');

        $dayStart = new \DateTimeImmutable($dateStr.' 00:00:00');
        $dayEnd   = $dayStart->modify('+1 day');

        if ($this->isGranted(Permission::PLANNING_VIEW_ALL)) {
            $shifts = $repo->findBetween($dayStart, $dayEnd);
        } else {
            $user = $security->getUser();
            if (!$user) return $this->json([]);
            $shifts = $repo->findForAgentBetween($user, $dayStart, $dayEnd);
        }

        // 🔥 GROUPAGE PAR SITE
        $bySite = [];

        foreach ($shifts as $shift) {
            $site = method_exists($shift, 'getSite') && $shift->getSite()
                ? (string) $shift->getSite()
                : 'Sans site';

            $agent = $shift->getAgent();
            $agentLabel = $agent
                ? $agent->getPrenom().' '.$agent->getNom()
                : 'Sans agent';

            $bySite[$site][] = [
                'id' => $shift->getId(),
                'title' => $agentLabel.' — '.$shift->getPoste(),
                'start' => $shift->getStartAt()->format('Y-m-d\TH:i:sP'),
                'end'   => $shift->getEndAt()->format('Y-m-d\TH:i:sP'),
            ];
        }

        return $this->json($bySite);
    }
}
