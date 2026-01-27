<?php

namespace App\Controller\Admin;

use App\Entity\TaskTemplate;
use App\Form\Admin\TaskTemplateType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\TaskTemplateRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/task-templates')]
#[IsGranted(Permission::TASK_ADMIN_VIEW)]
class TaskTemplateAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('', name: 'admin_task_templates_index', methods: ['GET'])]
    public function index(TaskTemplateRepository $repo): Response
    {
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
        $tpl = new TaskTemplate();

        $form = $this->createForm(TaskTemplateType::class, $tpl);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($tpl);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_task_templates_index');
        }

        return $this->render('admin/task_templates/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id<\d+>}/edit', name: 'admin_task_templates_edit', methods: ['GET','POST'])]
    public function edit(TaskTemplate $tpl, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(TaskTemplateType::class, $tpl);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_task_templates_index');
        }

        return $this->render('admin/task_templates/edit.html.twig', [
            'tpl'  => $tpl,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id<\d+>}/delete', name: 'admin_task_templates_delete', methods: ['POST'])]
    #[IsGranted(Permission::TASK_ADMIN_EDIT)]
    public function delete(TaskTemplate $tpl, Request $request, EntityManagerInterface $em): Response
    {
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

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_task_templates_index');
    }
}
