<?php

namespace App\Controller;

use App\Entity\PlanningCalendarToken;
use App\Entity\User;
use App\Repository\PlanningCalendarTokenRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/planning')]
#[IsGranted(Permission::PLANNING_VIEW_ALL)]
class PlanningTokenController extends AbstractController
{
    #[Route('/agent/{id}/ics-token', name: 'planning_agent_ics_token', methods: ['POST'])]
    public function createOrResetToken(
        User $agent,
        PlanningCalendarTokenRepository $repo,
        EntityManagerInterface $em
    ): RedirectResponse {
        $existing = $repo->findOneBy(['user' => $agent]);
        if ($existing) {
            // reset simple = disable old + create new
            $existing->setEnabled(false);
            $em->flush();
        }

        $token = (new PlanningCalendarToken())->setUser($agent);
        $em->persist($token);
        $em->flush();

        $this->addFlash('success', 'Token ICS généré pour '.$agent->getPrenom().' '.$agent->getNom());
        return $this->redirectToRoute('planning_calendar');
    }
}
