<?php

namespace App\Controller\Admin;

use App\Entity\DriverBan;
use App\Repository\DriverBanRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/driver-ban')]
#[IsGranted(Permission::DRIVER_BAN_ADMIN)]
class DriverBanAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * Liste tous les bannissements avec filtres
     */
    #[Route('', name: 'admin_driver_ban_index', methods: ['GET'])]
    public function index(Request $request, DriverBanRepository $repo): Response
    {
        $status = $request->query->get('status');
        $plate = $request->query->get('plate');

        $bans = $repo->findWithFilters($status, $plate);
        $counts = $repo->countByStatus();

        return $this->render('admin/driver_ban/index.html.twig', [
            'bans' => $bans,
            'counts' => $counts,
            'currentStatus' => $status,
            'currentPlate' => $plate,
        ]);
    }

    /**
     * Liste les demandes en attente
     */
    #[Route('/pending', name: 'admin_driver_ban_pending', methods: ['GET'])]
    public function pending(DriverBanRepository $repo): Response
    {
        $pendingBans = $repo->findPending();

        return $this->render('admin/driver_ban/pending.html.twig', [
            'bans' => $pendingBans,
        ]);
    }

    /**
     * Liste les bannissements actifs
     */
    #[Route('/active', name: 'admin_driver_ban_active', methods: ['GET'])]
    public function active(DriverBanRepository $repo): Response
    {
        $activeBans = $repo->findActive();

        return $this->render('admin/driver_ban/active.html.twig', [
            'bans' => $activeBans,
        ]);
    }

    /**
     * Voir les détails d'un bannissement
     */
    #[Route('/{id}', name: 'admin_driver_ban_show', methods: ['GET'])]
    public function show(DriverBan $ban): Response
    {
        return $this->render('admin/driver_ban/show.html.twig', [
            'ban' => $ban,
        ]);
    }

    /**
     * Approuver une demande de bannissement
     */
    #[Route('/{id}/approve', name: 'admin_driver_ban_approve', methods: ['POST'])]
    public function approve(
        DriverBan $ban,
        EntityManagerInterface $em,
        Request $request
    ): Response {
        // Validation CSRF
        if (!$this->isCsrfTokenValid('driver_ban_approve_' . $ban->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('admin_driver_ban_pending');
        }

        if (!$ban->isPending()) {
            $this->addFlash('danger', $this->translator->trans('flash.driver_ban.already_processed'));
            return $this->redirectToRoute('admin_driver_ban_pending');
        }

        $ban->approve($this->getUser());
        $em->flush();

        $durationText = $ban->isIndefinite()
            ? $this->translator->trans('flash.driver_ban.indefinite_duration')
            : $this->translator->trans('flash.driver_ban.for_duration', ['%duration%' => $ban->getDurationLabel()]);

        $this->addFlash('success', $this->translator->trans('flash.driver_ban.approved', [
            '%name%' => $ban->getDriverFullName(),
            '%plate%' => $ban->getPlate(),
            '%duration%' => $durationText,
        ]));

        return $this->redirectToRoute('admin_driver_ban_pending');
    }

    /**
     * Refuser une demande de bannissement
     */
    #[Route('/{id}/reject', name: 'admin_driver_ban_reject', methods: ['POST'])]
    public function reject(
        DriverBan $ban,
        EntityManagerInterface $em,
        Request $request
    ): Response {
        // Validation CSRF
        if (!$this->isCsrfTokenValid('driver_ban_reject_' . $ban->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('admin_driver_ban_pending');
        }

        if (!$ban->isPending()) {
            $this->addFlash('danger', $this->translator->trans('flash.driver_ban.already_processed'));
            return $this->redirectToRoute('admin_driver_ban_pending');
        }

        $rejectionReason = $request->request->get('rejection_reason');
        $ban->reject($this->getUser(), $rejectionReason);
        $em->flush();

        $this->addFlash('warning', $this->translator->trans('flash.driver_ban.rejected', [
            '%name%' => $ban->getDriverFullName(),
        ]));

        return $this->redirectToRoute('admin_driver_ban_pending');
    }

    /**
     * Vérifier si une plaque est bannie (endpoint AJAX)
     */
    #[Route('/check-plate', name: 'admin_driver_ban_check_plate', methods: ['GET'])]
    public function checkPlate(Request $request, DriverBanRepository $repo): JsonResponse
    {
        $plate = $request->query->get('plate', '');

        if (empty($plate)) {
            return $this->json(['banned' => false, 'message' => 'Aucune plaque fournie']);
        }

        $isBanned = $repo->isPlateCurrentlyBanned($plate);
        $activeBans = $repo->findByPlate($plate, true);

        return $this->json([
            'banned' => $isBanned,
            'count' => count($activeBans),
            'message' => $isBanned
                ? 'Cette plaque est actuellement bannie'
                : 'Cette plaque n\'est pas bannie',
        ]);
    }
}
