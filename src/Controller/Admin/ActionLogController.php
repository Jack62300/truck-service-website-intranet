<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use App\Repository\ActionLogRepository;
use App\Security\Permission;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/logs')]
#[IsGranted(Permission::ACTION_LOG_VIEW)]
class ActionLogController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('', name: 'admin_action_log_index', methods: ['GET'])]
    public function index(
        Request $request,
        ActionLogRepository $actionLogRepo,
        UserRepository $userRepo
    ): Response {
        // Filtres
        $actionType = $request->query->get('actionType');
        $userType = $request->query->get('userType'); // 'admin', 'user', ou null
        $userId = $request->query->get('userId');
        $page = max(1, (int) $request->query->get('page', 1));
        $perPage = 20;

        // Convertir userType en isAdmin
        $isAdmin = match ($userType) {
            'admin' => true,
            'user' => false,
            default => null,
        };

        // Récupérer les logs
        $logs = $actionLogRepo->findWithFilters(
            $actionType,
            $isAdmin,
            $userId ? (int) $userId : null,
            $perPage,
            ($page - 1) * $perPage
        );

        // Compter le total
        $totalLogs = $actionLogRepo->countWithFilters(
            $actionType,
            $isAdmin,
            $userId ? (int) $userId : null
        );

        $totalPages = ceil($totalLogs / $perPage);

        // Statistiques
        $statsByType = $actionLogRepo->getStatsByActionType();

        // Liste des utilisateurs pour le filtre
        $users = $userRepo->findBy(['isActive' => true], ['prenom' => 'ASC']);

        return $this->render('admin/action_log/index.html.twig', [
            'logs' => $logs,
            'statsByType' => $statsByType,
            'users' => $users,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalLogs' => $totalLogs,
            'filters' => [
                'actionType' => $actionType,
                'userType' => $userType,
                'userId' => $userId,
            ],
        ]);
    }

    #[Route('/clear-old', name: 'admin_action_log_clear_old', methods: ['POST'])]
    public function clearOld(
        Request $request,
        ActionLogRepository $actionLogRepo
    ): Response {
        $this->denyAccessUnlessGranted(Permission::ACTION_LOG_VIEW);

        $days = (int) $request->request->get('days', 90);

        if ($days < 30) {
            $this->addFlash('error', $this->translator->trans('flash.action_log.min_days_required'));
            return $this->redirectToRoute('admin_action_log_index');
        }

        $deleted = $actionLogRepo->deleteOlderThan($days);

        $this->addFlash('success', $this->translator->trans('flash.action_log.deleted', [
            '%count%' => $deleted,
            '%days%' => $days,
        ]));

        return $this->redirectToRoute('admin_action_log_index');
    }
}
