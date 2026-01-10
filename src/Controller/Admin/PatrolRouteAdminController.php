<?php

namespace App\Controller\Admin;

use App\Entity\PatrolRoute;
use App\Form\PatrolRouteType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/patrol-routes')]
#[IsGranted('ROLE_ADMIN')]
class PatrolRouteAdminController extends AbstractController
{
    #[Route('', name: 'admin_patrol_routes')]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('admin/patrol_route/index.html.twig', [
            'routes' => $em->getRepository(PatrolRoute::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_patrol_route_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $route = new PatrolRoute();
        $form = $this->createForm(PatrolRouteType::class, $route);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($route);
            $em->flush();

            $this->addFlash('success', 'Le parcours de ronde a été créé avec succès.');

            return $this->redirectToRoute('admin_patrol_routes');
        }

        return $this->render('admin/patrol_route/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Créer un parcours de ronde',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_patrol_route_edit')]
    public function edit(PatrolRoute $route, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PatrolRouteType::class, $route);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Parcours de ronde modifié.');
            return $this->redirectToRoute('admin_patrol_routes');
        }

        return $this->render('admin/patrol_route/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Modifier le parcours de ronde',
        ]);
    }

    #[Route('/{id}/checkpoints', name: 'admin_patrol_route_checkpoints')]
    public function checkpoints(PatrolRoute $route, EntityManagerInterface $em): Response
    {
        $routeWithCheckpoints = $em->getRepository(PatrolRoute::class)->findWithCheckpoints($route->getId());

        return $this->render('admin/patrol_route/checkpoints.html.twig', [
            'route' => $routeWithCheckpoints,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_patrol_route_delete', methods: ['POST'])]
    public function delete(PatrolRoute $route, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete_patrol_route_'.$route->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($route);
        $em->flush();

        $this->addFlash('success', 'Parcours de ronde supprimé.');
        return $this->redirectToRoute('admin_patrol_routes');
    }
}
