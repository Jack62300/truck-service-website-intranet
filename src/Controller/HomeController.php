<?php

namespace App\Controller;

use App\Repository\PassageConsigneRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(PassageConsigneRepository $repo): Response
    {
        return $this->render('home/index.html.twig', [
            'consignes' => $repo->findLatest()
        ]);
    }

    #[Route('/plan', name: 'parking_dashboard')]
    public function dashboard(): Response
    {
        return $this->render('plan/index.html.twig');
    }
}
