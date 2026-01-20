<?php

namespace App\Controller\Admin;

use App\Entity\Tasks;
use App\Repository\TaskBoardRepository;
use App\Security\Permission;
use App\Service\ActionLoggerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/tasks')]
#[IsGranted(Permission::TASK_ADMIN_VIEW)]
class TaskHistoryController extends AbstractController
{
    public function __construct(
        private readonly TaskBoardRepository $boardRepo,
        private readonly ActionLoggerService $logger,
    ) {}

    /**
     * Historique des tâches archivées (par shift)
     */
    #[Route('/history', name: 'admin_tasks_history')]
    public function history(Request $request): Response
    {
        // Log page access
        $this->logger->log(
            ActionLoggerService::ACTION_VIEW,
            'Consultation de l\'historique des tâches'
        );

        $shift = $request->query->getString('shift', Tasks::SHIFT_DAY);
        if (!in_array($shift, [Tasks::SHIFT_DAY, Tasks::SHIFT_NIGHT], true)) {
            $shift = Tasks::SHIFT_DAY;
        }

        $limit = $request->query->getInt('limit', 50);
        $limit = max(10, min(200, $limit)); // Entre 10 et 200

        // Récupère l'historique des boards (triés par date décroissante)
        $boards = $this->boardRepo->findHistory($shift, $limit);

        return $this->render('admin/tasks/history.html.twig', [
            'boards' => $boards,
            'shift' => $shift,
            'limit' => $limit,
            'SHIFT_DAY' => Tasks::SHIFT_DAY,
            'SHIFT_NIGHT' => Tasks::SHIFT_NIGHT,
        ]);
    }

    /**
     * Détail d'un board archivé avec toutes ses tâches
     */
    #[Route('/board/{id}', name: 'admin_tasks_board_detail')]
    public function boardDetail(int $id): Response
    {
        $board = $this->boardRepo->find($id);

        if (!$board) {
            throw $this->createNotFoundException('Tableau non trouvé');
        }

        // Log access
        $this->logger->log(
            ActionLoggerService::ACTION_VIEW,
            sprintf('Consultation du tableau de tâches #%d (%s - %s)',
                $id,
                $board->getBoardDate()->format('d/m/Y'),
                $board->getShift()
            ),
            'TaskBoard',
            $id
        );

        $tasks = $board->getTasks();

        // Statistiques
        $stats = [
            'total' => count($tasks),
            'terminee' => 0,
            'non_fait' => 0,
            'en_cours' => 0,
            'a_faire' => 0,
        ];

        foreach ($tasks as $task) {
            $status = $task->getTechnicalSummary();
            match($status) {
                Tasks::TECH_TERMINEE => $stats['terminee']++,
                Tasks::TECH_NON_FAIT => $stats['non_fait']++,
                Tasks::TECH_EN_COURS => $stats['en_cours']++,
                Tasks::TECH_A_FAIRE => $stats['a_faire']++,
                default => null,
            };
        }

        return $this->render('admin/tasks/board_detail.html.twig', [
            'board' => $board,
            'tasks' => $tasks,
            'stats' => $stats,
        ]);
    }
}
