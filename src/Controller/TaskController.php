<?php

namespace App\Controller;

use App\Entity\Tasks;
use App\Form\TaskAgentsType;
use App\Form\StartTaskType;
use App\Repository\TasksRepository;
use App\Security\Permission;
use App\Service\TaskBoardManager;
use App\Service\TaskExecutionPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

class TaskController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('/tasks', name: 'tasks_index', methods: ['GET'])]
    #[IsGranted(Permission::TASK_VIEW)]
    public function index(
        Request $request,
        TasksRepository $repo,
        TaskBoardManager $boardManager
    ): Response {
        $shift = $request->query->getString('shift', Tasks::SHIFT_DAY);
        if (!in_array($shift, [Tasks::SHIFT_DAY, Tasks::SHIFT_NIGHT], true)) {
            $shift = Tasks::SHIFT_DAY;
        }

        $now = new \DateTimeImmutable(
            'now',
            new \DateTimeZone('Europe/Paris')
        );

        // Résolution de la runDate (jour actuel en timezone configurée)
        $runDate = $now->setTime(0, 0, 0);

        // ✅ Génération du tableau courant si vide
        $boardManager->ensureCurrentFromTemplates($shift, $now);

        // ✅ Chargement des tâches courantes (non archivées) pour le jour actuel uniquement
        $tasks = $repo->findCurrentForShift($shift, $runDate);

        return $this->render('tasks/index.html.twig', [
            'tasks'      => $tasks,
            'shift'      => $shift,
            'SHIFT_DAY'  => Tasks::SHIFT_DAY,
            'SHIFT_NIGHT'=> Tasks::SHIFT_NIGHT,
            'page'       => 1,
            'pages'      => 1,
        ]);
    }

    #[Route('/tasks/{id}/edit-agents', name: 'tasks_edit_agents', methods: ['GET','POST'])]
    #[IsGranted(Permission::TASK_VIEW)]
    public function editAgents(
        Tasks $task,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if ($task->isLocked()) {
            throw $this->createAccessDeniedException('Tâche verrouillée.');
        }

        $form = $this->createForm(TaskAgentsType::class, $task);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
        }

        return $this->render('tasks/edit_agents.html.twig', [
            'task' => $task,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/tasks/{id}/start', name: 'tasks_start', methods: ['POST'])]
    #[IsGranted(Permission::TASK_START)]
    public function start(
        Tasks $task,
        Request $request,
        TaskExecutionPolicy $policy,
        EntityManagerInterface $em,
        \App\Service\AlertNotificationService $alertService
    ): Response {
        if ($task->isLocked() || $task->getStartedAt() !== null) {
            throw $this->createAccessDeniedException('Tâche verrouillée ou déjà démarrée.');
        }

        if (
            !$this->isCsrfTokenValid(
                'start' . $task->getId(),
                (string) $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException();
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $decision = $policy->decide($task, $now);

        if ($decision === TaskExecutionPolicy::TOO_EARLY) {
            $this->addFlash('warning', $this->translator->trans('flash.task_too_early'));
            return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
        }

        if ($decision === TaskExecutionPolicy::TOO_LATE) {
            $user = $this->getUser();

            $agentName = $user
                ? trim($user->getPrenom() . ' ' . $user->getNom())
                : '';

            $task->setAgent1($agentName);
            $task->markNotDone();

            $em->flush();

            // Génération d'une alerte pour la tâche NON FAITE
            $alertService->createTaskNotDoneAlert(
                $task->getTitle(),
                $task->getShift(),
                $task->getScheduledAt(),
                $agentName,
                $task->getId()
            );

            $this->addFlash('danger', $this->translator->trans('flash.task_too_late'));
            return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
        }

        if ($decision === TaskExecutionPolicy::OK_REASON_REQUIRED) {
            return $this->redirectToRoute('tasks_start_reason', [
                'id' => $task->getId(),
            ]);
        }

        // ✅ Démarrage direct
       $user = $this->getUser();

        $agentName = $user
            ? trim($user->getPrenom() . ' ' . $user->getNom())
            : '';

        $task->markStarted($agentName);

        if ($task->hasPointage()) {
            $task->setPointageStatus(Tasks::POINTAGE_IN_PROGRESS);
            $this->addFlash('info', $this->translator->trans('flash.pointage_in_progress'));
        }

        $em->flush();
        $this->addFlash('success', $this->translator->trans('flash.task_started'));

        return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
    }

    #[Route('/tasks/{id}/start-reason', name: 'tasks_start_reason', methods: ['GET','POST'])]
    #[IsGranted(Permission::TASK_START)]
    public function startWithReason(
        Tasks $task,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $form = $this->createForm(StartTaskType::class);
        $form->handleRequest($request);

        $error = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $reason = trim((string) $form->get('startReason')->getData());

            if ($reason === '') {
                // Ajouter l'erreur sur le champ du formulaire
                $form->get('startReason')->addError(
                    new \Symfony\Component\Form\FormError('La raison est obligatoire pour démarrer cette tâche en avance ou en retard.')
                );
            } else {
                $user = $this->getUser();

                $agentName = $user
                    ? trim($user->getPrenom() . ' ' . $user->getNom())
                    : '';

                $task->markStarted($agentName, $reason);

                if ($task->hasPointage()) {
                    $task->setPointageStatus(Tasks::POINTAGE_IN_PROGRESS);
                    $this->addFlash('info', $this->translator->trans('flash.pointage_in_progress'));
                }

                $em->flush();
                $this->addFlash('success', $this->translator->trans('flash.task_started'));
                return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
            }
        }

        return $this->render('tasks/start_reason.html.twig', [
            'task' => $task,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/tasks/{id}/stop', name: 'tasks_stop', methods: ['POST'])]
    #[IsGranted(Permission::TASK_STOP)]
    public function stop(
        Tasks $task,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if ($task->isLocked()) {
            throw $this->createAccessDeniedException('Tâche verrouillée.');
        }

        if (
            !$this->isCsrfTokenValid(
                'stop' . $task->getId(),
                (string) $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException();
        }

        if ($task->getStartedAt() === null) {
            $this->addFlash('warning', $this->translator->trans('flash.task_not_started'));
            return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
        }

        $task->markFinished();

        if ($task->hasPointage()) {
            $task->setPointageStatus(Tasks::POINTAGE_TO_CONTROL);
            $this->addFlash('info', $this->translator->trans('flash.pointage_to_control'));
        }

        $em->flush();
        $this->addFlash('success', $this->translator->trans('flash.task_stopped'));

        return $this->redirectToRoute('tasks_index', ['shift' => $task->getShift()]);
    }
}
