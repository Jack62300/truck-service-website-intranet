<?php

namespace App\Controller\Admin;

use App\Entity\TicketCategory;
use App\Repository\TicketCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/ticket-categories')]
#[IsGranted('ROLE_DEV')]
class TicketCategoryAdminController extends AbstractController
{
    #[Route('', name: 'admin_ticket_category_index', methods: ['GET'])]
    public function index(TicketCategoryRepository $repo): Response
    {
        return $this->render('admin/ticket_category/index.html.twig', [
            'categories' => $repo->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_ticket_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $name = trim($request->request->get('name', ''));
            $color = trim($request->request->get('color', '#3b82f6'));
            $icon = trim($request->request->get('icon', 'fas fa-tag'));

            if ($name === '') {
                $this->addFlash('danger', 'Le nom est obligatoire.');
                return $this->redirectToRoute('admin_ticket_category_new');
            }

            $category = new TicketCategory();
            $category->setName($name)->setColor($color)->setIcon($icon);
            $em->persist($category);
            $em->flush();

            $this->addFlash('success', 'Catégorie créée.');
            return $this->redirectToRoute('admin_ticket_category_index');
        }

        return $this->render('admin/ticket_category/form.html.twig', [
            'category' => null,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_ticket_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, TicketCategory $category, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $name = trim($request->request->get('name', ''));
            $color = trim($request->request->get('color', '#3b82f6'));
            $icon = trim($request->request->get('icon', 'fas fa-tag'));

            if ($name === '') {
                $this->addFlash('danger', 'Le nom est obligatoire.');
                return $this->redirectToRoute('admin_ticket_category_edit', ['id' => $category->getId()]);
            }

            $category->setName($name)->setColor($color)->setIcon($icon);
            $em->flush();

            $this->addFlash('success', 'Catégorie modifiée.');
            return $this->redirectToRoute('admin_ticket_category_index');
        }

        return $this->render('admin/ticket_category/form.html.twig', [
            'category' => $category,
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_ticket_category_toggle', methods: ['POST'])]
    public function toggle(Request $request, TicketCategory $category, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('toggle_ticket_category_' . $category->getId(), $token)) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_ticket_category_index');
        }

        $category->setIsActive(!$category->isActive());
        $em->flush();

        $status = $category->isActive() ? 'activée' : 'désactivée';
        $this->addFlash('success', "Catégorie {$status}.");
        return $this->redirectToRoute('admin_ticket_category_index');
    }
}
