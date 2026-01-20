<?php

namespace App\Controller;

use App\Repository\PlanningShiftRepository;
use App\Security\Permission;
use App\Service\AgentColorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(Permission::PLANNING_VIEW_ALL)]
class PlanningSitesTimelineController extends AbstractController
{
    #[Route('/planning/sites', name: 'planning_sites_timeline', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('planning/sites_timeline.html.twig', [
            'isAdmin' => $this->isGranted(Permission::PLANNING_VIEW_ALL),
        ]);
    }

    #[Route('/planning/sites/data', name: 'planning_sites_timeline_data', methods: ['GET'])]
    public function data(
        Request $request,
        PlanningShiftRepository $repo,
        Security $security,
        AgentColorService $colorService
    ): JsonResponse {
        // 🔹 Fenêtre serveur LARGE (le zoom est géré côté JS)
        $start = new \DateTimeImmutable('today -3 months');
        $end   = new \DateTimeImmutable('today +3 months');

        if ($this->isGranted(Permission::PLANNING_VIEW_ALL)) {
            $shifts = $repo->findBetween($start, $end);
        } else {
            $user = $security->getUser();
            if (!$user) {
                return $this->json(['groups' => [], 'items' => []]);
            }
            $shifts = $repo->findForAgentBetween($user, $start, $end);
        }

        $groups = [];
        $siteGroupIds  = [];
        $posteGroupIds = [];
        $items = [];

        foreach ($shifts as $shift) {
            $agent = $shift->getAgent();
            $agentLabel = $agent
                ? $agent->getPrenom().' '.$agent->getNom()
                : 'Sans agent';

            $site = method_exists($shift, 'getSite') && $shift->getSite()
                ? (string) $shift->getSite()
                : 'Sans site';

            $poste = $shift->getPoste() ?: 'Sans poste';

            // ===== GROUP SITE =====
            if (!isset($siteGroupIds[$site])) {
                $siteGroupIds[$site] = 'site_' . md5($site);
                $groups[] = [
                    'id' => $siteGroupIds[$site],
                    'content' => $site,
                    'nestedGroups' => [],
                ];
            }

            // ===== GROUP POSTE =====
            $posteKey = $site.'||'.$poste;
            if (!isset($posteGroupIds[$posteKey])) {
                $posteGroupIds[$posteKey] = 'poste_' . md5($posteKey);

                foreach ($groups as &$g) {
                    if ($g['id'] === $siteGroupIds[$site]) {
                        $g['nestedGroups'][] = $posteGroupIds[$posteKey];
                        break;
                    }
                }

                $groups[] = [
                    'id' => $posteGroupIds[$posteKey],
                    'content' => $poste,
                    'treeLevel' => 2,
                ];
            }

            // ===== DATES =====
            $startAt = $shift->getStartAt();
            $endAt   = $shift->getEndAt();

            if ($startAt instanceof \DateTime) {
                $startAt = \DateTimeImmutable::createFromMutable($startAt);
            }
            if ($endAt instanceof \DateTime) {
                $endAt = \DateTimeImmutable::createFromMutable($endAt);
            }

            // ===== COULEUR AGENT =====
            $bg = '#4b5563';
            $fg = '#ffffff';

            if ($agent) {
                $bg = $colorService->getColorForAgent($agent);
                $fg = $colorService->getReadableTextColor($bg);
            }

            // ===== CONTENT HTML =====
            $content = sprintf(
                '<div>
                    <strong>%s</strong><br>
                    <small>%s → %s</small>
                 </div>',
                htmlspecialchars($agentLabel),
                $startAt->format('H:i'),
                $endAt->format('H:i')
            );

            $items[] = [
                'id'      => $shift->getId(),
                'group'   => $posteGroupIds[$posteKey],
                'start'   => $startAt->format(\DateTimeInterface::ATOM),
                'end'     => $endAt->format(\DateTimeInterface::ATOM),
                'content' => $content,
                'title'   => $agentLabel.' – '.$poste.' ('.$site.')',
                'style'   => sprintf(
                    'background-color:%s;color:%s;border-color:%s;',
                    $bg,
                    $fg,
                    $bg
                ),
            ];
        }

        return $this->json([
            'groups' => $groups,
            'items'  => $items,
        ]);
    }

    #[Route('/planning/sites/update', name: 'planning_sites_timeline_update', methods: ['POST'])]
    #[IsGranted(Permission::PLANNING_VIEW_ALL)]
    public function update(
        Request $request,
        PlanningShiftRepository $repo,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true) ?? [];

        $shift = $repo->find($data['id'] ?? null);
        if (!$shift) {
            return $this->json(['ok' => false], 404);
        }

        $shift->setStartAt(new \DateTimeImmutable($data['start']));
        $shift->setEndAt(new \DateTimeImmutable($data['end']));

        $em->flush();

        return $this->json(['ok' => true]);
    }
}
