<?php

namespace App\Controller\Admin;

use App\Repository\PanicAlertRepository;
use App\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/sos')]
#[IsGranted(Permission::SOS_VIEW_ALERTS)]
class PanicAdminController extends AbstractController
{
    #[Route('', name: 'admin_panic_dashboard', methods: ['GET'])]
    public function dashboard(PanicAlertRepository $repo): Response
    {
        return $this->render('admin/panic/dashboard.html.twig', [
            'activeAlerts' => $repo->findActive(),
            'latestAlerts' => $repo->findLatest(50),
        ]);
    }
}
