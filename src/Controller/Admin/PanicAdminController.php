<?php

namespace App\Controller\Admin;

use App\Entity\PanicAlert;
use App\Repository\PanicAlertRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/sos')]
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

    #[Route('/{id}/resolve', name: 'admin_panic_resolve', methods: ['POST'])]
    public function resolve(
        PanicAlert $alert,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('resolve_' . $alert->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($alert->isActive()) {
            $alert->resolve($this->getUser());
            $em->flush();
            $this->addFlash('success', 'Alerte SOS clôturée.');
        }

        return $this->redirectToRoute('admin_panic_dashboard');
    }

    #[Route('/{id}/delete', name: 'admin_panic_delete', methods: ['POST'])]
    #[IsGranted(Permission::SOS_VIEW_ALERTS)]
    public function delete(
        PanicAlert $alert,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('delete_' . $alert->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($alert);
        $em->flush();
        $this->addFlash('success', 'Alerte SOS supprimée.');

        return $this->redirectToRoute('admin_panic_dashboard');
    }
}
