<?php

namespace App\Controller\Admin;

use App\Entity\MainLog;
use App\Repository\MainLogRepository;
use App\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/main-courantes')]
#[IsGranted(Permission::MAINLOG_VIEW)]
class MainLogAdminController extends AbstractController
{
    #[Route('', name: 'admin_mainlog_index', methods: ['GET'])]
    public function index(MainLogRepository $repo): Response
    {
        return $this->render('admin/mainlog/index.html.twig', [
            'logs' => $repo->findLatest(200),
        ]);
    }

    #[Route('/{id}', name: 'admin_mainlog_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(MainLog $log): Response
    {
        return $this->render('admin/mainlog/show.html.twig', [
            'log' => $log,
        ]);
    }
}
