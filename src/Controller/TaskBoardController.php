<?php

namespace App\Controller;

use App\Entity\Tasks;
use App\Repository\TaskBoardRepository;
use App\Service\TaskBoardManager;
use App\Service\TaskPdfGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/tasks/board')]
class TaskBoardController extends AbstractController
{
    #[Route('/{shift}/history', name: 'tasks_board_history', methods: ['GET'])]
    public function history(string $shift, TaskBoardRepository $repo): Response
    {
        if (!in_array($shift, [Tasks::SHIFT_DAY, Tasks::SHIFT_NIGHT], true)) {
            $shift = Tasks::SHIFT_DAY;
        }

        return $this->render('tasks/board_history.html.twig', [
            'shift'  => $shift,
            'boards' => $repo->findHistory($shift, 80),
        ]);
    }

    #[Route('/{shift}/export', name: 'tasks_board_export', methods: ['POST'])]
    public function exportAndReset(
        string $shift,
        Request $request,
        TaskBoardManager $manager,
        TaskPdfGenerator $pdf,
        EntityManagerInterface $em
    ): Response {
        if (!in_array($shift, [Tasks::SHIFT_DAY, Tasks::SHIFT_NIGHT], true)) {
            $shift = Tasks::SHIFT_DAY;
        }

        if (
            !$this->isCsrfTokenValid(
                'board_export_' . $shift,
                (string) $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException();
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));

        $manager->ensureCurrentFromTemplates($shift, $now);

        $board = $manager->archiveCurrentBoard($shift, $now);
        if (!$board) {
            $this->addFlash('warning', 'Aucune tâche à sauvegarder.');
            return $this->redirectToRoute('tasks_index', ['shift' => $shift]);
        }

        $absPath = $pdf->generate($board);
        $board->setPdfPath(
            str_replace(
                $this->getParameter('kernel.project_dir') . '/public/',
                '',
                $absPath
            )
        );
        $em->flush();

        $manager->resetShift($shift, $now);

        return new BinaryFileResponse($absPath);
    }

    #[Route('/{shift}/reset', name: 'tasks_board_reset', methods: ['POST'])]
    public function resetOnly(
        string $shift,
        Request $request,
        TaskBoardManager $manager
    ): Response {
        if (!in_array($shift, [Tasks::SHIFT_DAY, Tasks::SHIFT_NIGHT], true)) {
            $shift = Tasks::SHIFT_DAY;
        }

        if (
            !$this->isCsrfTokenValid(
                'board_reset_' . $shift,
                (string) $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException();
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));

        $manager->resetShift($shift, $now);

        $this->addFlash('success', 'Tableau réinitialisé.');

        return $this->redirectToRoute('tasks_index', ['shift' => $shift]);
    }
}
