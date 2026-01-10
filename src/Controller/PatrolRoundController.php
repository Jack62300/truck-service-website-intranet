<?php

namespace App\Controller;

use App\Entity\ScheduledRound;
use App\Repository\ScheduledRoundRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/patrol')]
#[IsGranted('ROLE_AGENT')]
class PatrolRoundController extends AbstractController
{
    #[Route('/rounds', name: 'patrol_rounds_list')]
    public function list(ScheduledRoundRepository $scheduledRoundRepo): Response
    {
        $user = $this->getUser();

        // Get all active scheduled rounds assigned to this user
        $scheduledRounds = $scheduledRoundRepo->createQueryBuilder('sr')
            ->leftJoin('sr.agents', 'a')
            ->leftJoin('sr.route', 'r')
            ->addSelect('a', 'r')
            ->where('sr.isActive = :active')
            ->andWhere('a = :user')
            ->andWhere('r.isActive = :routeActive')
            ->setParameter('active', true)
            ->setParameter('user', $user)
            ->setParameter('routeActive', true)
            ->orderBy('sr.scheduledTime', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('patrol/rounds_list.html.twig', [
            'scheduledRounds' => $scheduledRounds,
        ]);
    }

    #[Route('/rounds/{id}/start', name: 'patrol_round_start')]
    public function start(ScheduledRound $scheduledRound): Response
    {
        // Verify user is assigned to this round
        if (!$scheduledRound->getAgents()->contains($this->getUser())) {
            $this->addFlash('danger', 'Vous n\'êtes pas assigné à cette ronde.');
            return $this->redirectToRoute('patrol_rounds_list');
        }

        // Check if round is active
        if (!$scheduledRound->isActive() || !$scheduledRound->getRoute()->isActive()) {
            $this->addFlash('danger', 'Cette ronde n\'est pas active.');
            return $this->redirectToRoute('patrol_rounds_list');
        }

        // TODO: Create RoundExecution in Phase 3
        // For now, just show a placeholder

        return $this->render('patrol/start.html.twig', [
            'scheduledRound' => $scheduledRound,
            'route' => $scheduledRound->getRoute(),
        ]);
    }
}
