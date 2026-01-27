<?php

namespace App\Controller\Admin;

use App\Entity\Tasks;
use App\Form\Admin\TaskAdminCreateType;
use App\Form\Admin\TaskAdminUpdateType;
use App\Form\Admin\TaskAdminFullType;
use App\Repository\TasksRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin')]
#[IsGranted(Permission::TASK_ADMIN_VIEW)]
class TaskAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    /**
     * Liste des tâches (ADMIN)
     */
   #[Route('/tasks', name: 'admin_tasks_index', methods: ['GET'])]
    public function index(Request $request, TasksRepository $repo): Response
    {

        $shift = $request->query->get('shift');
       $date = $request->query->get('date'); // yyyy-mm-dd
        $runDate = null;
        if ($date) {
            $runDate = (new \DateTimeImmutable($date, new \DateTimeZone('Europe/Paris')))->setTime(0,0,0);
        }

        $tasks = $repo->findForAdminRunDate($shift ?: null, $runDate);

        return $this->render('admin/tasks/index.html.twig', [
            'tasks' => $tasks,
            'shift' => $shift,
            'selectedDate' => $date,
            'runDate' => $runDate,
        ]);
    }

    /**
     * Création d'une tâche (ADMIN – strict minimum)
     */
    #[Route('/tasks/new', name: 'admin_tasks_new', methods: ['GET','POST'])]
    #[IsGranted(Permission::TASK_ADMIN_CREATE)]
    public function new(Request $request, EntityManagerInterface $em): Response
    {

        $task = new Tasks();

        // Valeurs métier par défaut à la création
        $task->setTechnicalSummary(Tasks::TECH_A_FAIRE);
        $task->setLocked(false);
        $task->setAgent1('');

        $form = $this->createForm(TaskAdminCreateType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $em->persist($task);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_tasks_index');
        }

        return $this->render('admin/tasks/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Édition ADMIN courante (limitée)
     */
    #[Route('/tasks/{id}/update', name: 'admin_tasks_update', methods: ['GET','POST'])]
    #[IsGranted(Permission::TASK_ADMIN_EDIT)]
    public function update(
        Tasks $task,
        Request $request,
        EntityManagerInterface $em
    ): Response {

        $form = $this->createForm(TaskAdminUpdateType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_tasks_index');
        }

        return $this->render('admin/tasks/update.html.twig', [
            'task' => $task,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Édition ADMIN avancée (tout éditable)
     */
    #[Route('/tasks/{id}/full-edit', name: 'admin_tasks_full', methods: ['GET','POST'])]
    #[IsGranted(Permission::TASK_ADMIN_EDIT)]
    public function fullEdit(
        Tasks $task,
        Request $request,
        EntityManagerInterface $em
    ): Response {

        $form = $this->createForm(TaskAdminFullType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('warning', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_tasks_index');
        }

        return $this->render('admin/tasks/full_edit.html.twig', [
            'task' => $task,
            'form' => $form->createView(),
        ]);
    }
}
