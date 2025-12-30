<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/planning')]
class PlanningController extends AbstractController
{
    #[Route('', name: 'planning_calendar', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(UserRepository $userRepo): Response
    {
        // Managers: liste des agents
        $users = [];
        if ($this->isGranted('ROLE_ADMIN')) {
            $users = $userRepo->findBy(['isActive' => true], ['nom' => 'ASC']);
        }

        return $this->render('planning/calendar.html.twig', [
            'users' => $users,
        ]);
    }
}
