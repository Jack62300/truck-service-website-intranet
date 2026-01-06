<?php

namespace App\Controller\Admin;

use App\Entity\TaskTemplate;
use App\Form\Admin\TaskTemplateType;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\TaskTemplateRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/admin/task-templates')]
#[IsGranted('ROLE_SUPPORT')]
class TaskTemplateAdminController extends AbstractController
{
    #[Route('', name: 'admin_task_templates_index', methods: ['GET'])]
    public function index(TaskTemplateRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $items = $repo->findBy([], [
            'shift' => 'ASC',
            'plannedTime' => 'ASC'
        ]);

        return $this->render('admin/task_templates/index.html.twig', [
            'items' => $items,
        ]);
    }

    #[Route('/new', name: 'admin_task_templates_new', methods: ['GET','POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $tpl = new TaskTemplate();

        $form = $this->createForm(TaskTemplateType::class, $tpl);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($tpl);
            $em->flush();

            $this->addFlash('success', 'Tâche récurrente créée.');
            return $this->redirectToRoute('admin_task_templates_index');
        }

        return $this->render('admin/task_templates/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'admin_task_templates_edit', methods: ['GET','POST'])]
    public function edit(TaskTemplate $tpl, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $form = $this->createForm(TaskTemplateType::class, $tpl);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Tâche récurrente mise à jour.');
            return $this->redirectToRoute('admin_task_templates_index');
        }

        return $this->render('admin/task_templates/edit.html.twig', [
            'tpl'  => $tpl,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'admin_task_templates_delete', methods: ['POST'])]
    public function delete(TaskTemplate $tpl, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if (
            !$this->isCsrfTokenValid(
                'delete_tpl_' . $tpl->getId(),
                (string) $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($tpl);
        $em->flush();

        $this->addFlash('success', 'Tâche récurrente supprimée.');
        return $this->redirectToRoute('admin_task_templates_index');
    }
}
