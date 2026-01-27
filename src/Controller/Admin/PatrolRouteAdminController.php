<?php

namespace App\Controller\Admin;

use App\Entity\Checkpoint;
use App\Entity\PatrolRoute;
use App\Entity\RouteCheckpoint;
use App\Form\PatrolRouteType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/patrol-routes')]
#[IsGranted(Permission::PATROL_ADMIN_EDIT)]
class PatrolRouteAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('', name: 'admin_patrol_routes')]
    public function index(EntityManagerInterface $em): Response
    {
        // Charge les routes avec leurs checkpoints pour éviter les problèmes de lazy loading
        $routes = $em->createQueryBuilder()
            ->select('pr', 'rc')
            ->from(PatrolRoute::class, 'pr')
            ->leftJoin('pr.routeCheckpoints', 'rc')
            ->orderBy('pr.sector', 'ASC')
            ->addOrderBy('pr.name', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/patrol_route/index.html.twig', [
            'routes' => $routes,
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

            $this->addFlash('success', $this->translator->trans('flash.created'));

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

            $this->addFlash('success', $this->translator->trans('flash.updated'));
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

        // Filtre les checkpoints disponibles par secteur du parcours
        $availableCheckpoints = $em->getRepository(Checkpoint::class)->findBy(
            ['sector' => $route->getSector()],
            ['label' => 'ASC']
        );

        return $this->render('admin/patrol_route/checkpoints.html.twig', [
            'route' => $routeWithCheckpoints,
            'available_checkpoints' => $availableCheckpoints,
        ]);
    }

    /**
     * Ajoute un checkpoint au parcours
     */
    #[Route('/{id}/checkpoint/add', name: 'admin_patrol_route_add_checkpoint', methods: ['POST'])]
    public function addCheckpoint(PatrolRoute $route, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $checkpointId = $data['checkpointId'] ?? null;

        if (!$checkpointId) {
            return $this->json(['success' => false, 'error' => 'ID du checkpoint manquant'], 400);
        }

        $checkpoint = $em->getRepository(Checkpoint::class)->find($checkpointId);
        if (!$checkpoint) {
            return $this->json(['success' => false, 'error' => 'Checkpoint non trouvé'], 404);
        }

        // Vérifie si déjà assigné
        foreach ($route->getRouteCheckpoints() as $rc) {
            if ($rc->getCheckpoint()->getId() === $checkpoint->getId()) {
                return $this->json(['success' => false, 'error' => 'Ce point est déjà dans le parcours'], 400);
            }
        }

        // Calcule le prochain ordre
        $maxOrder = 0;
        foreach ($route->getRouteCheckpoints() as $rc) {
            if ($rc->getSequenceOrder() > $maxOrder) {
                $maxOrder = $rc->getSequenceOrder();
            }
        }

        // Crée la liaison
        $routeCheckpoint = new RouteCheckpoint();
        $routeCheckpoint->setRoute($route);
        $routeCheckpoint->setCheckpoint($checkpoint);
        $routeCheckpoint->setSequenceOrder($maxOrder + 1);

        $em->persist($routeCheckpoint);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Point ajouté au parcours',
            'routeCheckpointId' => $routeCheckpoint->getId(),
            'order' => $routeCheckpoint->getSequenceOrder()
        ]);
    }

    /**
     * Retire un checkpoint du parcours
     */
    #[Route('/{id}/checkpoint/{rcId}/remove', name: 'admin_patrol_route_remove_checkpoint', methods: ['POST'])]
    public function removeCheckpoint(PatrolRoute $route, int $rcId, EntityManagerInterface $em): JsonResponse
    {
        $routeCheckpoint = $em->getRepository(RouteCheckpoint::class)->find($rcId);

        if (!$routeCheckpoint || $routeCheckpoint->getRoute()->getId() !== $route->getId()) {
            return $this->json(['success' => false, 'error' => 'Point non trouvé dans ce parcours'], 404);
        }

        $removedOrder = $routeCheckpoint->getSequenceOrder();
        $em->remove($routeCheckpoint);

        // Réorganise les ordres
        foreach ($route->getRouteCheckpoints() as $rc) {
            if ($rc->getId() !== $rcId && $rc->getSequenceOrder() > $removedOrder) {
                $rc->setSequenceOrder($rc->getSequenceOrder() - 1);
            }
        }

        $em->flush();

        return $this->json(['success' => true, 'message' => 'Point retiré du parcours']);
    }

    /**
     * Déplace un checkpoint (monter/descendre)
     */
    #[Route('/{id}/checkpoint/{rcId}/move', name: 'admin_patrol_route_move_checkpoint', methods: ['POST'])]
    public function moveCheckpoint(PatrolRoute $route, int $rcId, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $direction = $data['direction'] ?? null;

        if (!in_array($direction, ['up', 'down'])) {
            return $this->json(['success' => false, 'error' => 'Direction invalide'], 400);
        }

        $routeCheckpoint = $em->getRepository(RouteCheckpoint::class)->find($rcId);

        if (!$routeCheckpoint || $routeCheckpoint->getRoute()->getId() !== $route->getId()) {
            return $this->json(['success' => false, 'error' => 'Point non trouvé dans ce parcours'], 404);
        }

        $currentOrder = $routeCheckpoint->getSequenceOrder();
        $targetOrder = $direction === 'up' ? $currentOrder - 1 : $currentOrder + 1;

        if ($targetOrder < 1) {
            return $this->json(['success' => false, 'error' => 'Déjà en première position'], 400);
        }

        // Trouve le checkpoint à échanger
        $swapCheckpoint = null;
        foreach ($route->getRouteCheckpoints() as $rc) {
            if ($rc->getSequenceOrder() === $targetOrder) {
                $swapCheckpoint = $rc;
                break;
            }
        }

        if (!$swapCheckpoint) {
            return $this->json(['success' => false, 'error' => 'Position cible invalide'], 400);
        }

        // Échange les positions
        $routeCheckpoint->setSequenceOrder($targetOrder);
        $swapCheckpoint->setSequenceOrder($currentOrder);

        $em->flush();

        return $this->json(['success' => true, 'message' => 'Position mise à jour']);
    }

    #[Route('/{id}/delete', name: 'admin_patrol_route_delete', methods: ['POST'])]
    public function delete(PatrolRoute $route, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete_patrol_route_'.$route->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($route);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_patrol_routes');
    }
}
