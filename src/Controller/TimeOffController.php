<?php

namespace App\Controller;

use App\Entity\TimeOff;
use App\Repository\TimeOffRepository;
use App\Security\Permission;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/time-off', name: 'time_off_')]
#[IsGranted(Permission::TIMEOFF_VIEW)]
class TimeOffController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    /**
     * Liste des demandes de congés de l'utilisateur
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(TimeOffRepository $repo): Response
    {
        $user = $this->getUser();
        $timeOffs = $repo->findByUser($user);

        // Calculer les CP restants (exemple: 25 jours par an)
        $currentYear = (int) date('Y');
        $cpTaken = $repo->countCPDaysForYear($user, $currentYear);
        $cpTotal = 25; // À récupérer depuis une config ou profil user
        $cpRemaining = $cpTotal - $cpTaken;

        return $this->render('time_off/index.html.twig', [
            'timeOffs' => $timeOffs,
            'cpTaken' => $cpTaken,
            'cpRemaining' => $cpRemaining,
            'cpTotal' => $cpTotal,
        ]);
    }

    /**
     * Formulaire de demande de congé
     */
    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, EmailNotificationService $emailService): Response
    {
        if ($request->isMethod('POST')) {
            $user = $this->getUser();

            $startDate = new \DateTime($request->request->get('startDate'));
            $endDate = new \DateTime($request->request->get('endDate'));
            $type = $request->request->get('type');
            $reason = $request->request->get('reason');

            if ($endDate < $startDate) {
                $this->addFlash('danger', $this->translator->trans('flash.date_end_before_start'));
                return $this->redirectToRoute('time_off_new');
            }

            $timeOff = new TimeOff();
            $timeOff->setUser($user);
            $timeOff->setStartDate($startDate);
            $timeOff->setEndDate($endDate);
            $timeOff->setType($type);
            $timeOff->setReason($reason);
            $timeOff->setStatus(TimeOff::STATUS_PENDING);

            $em->persist($timeOff);
            $em->flush();

            // Envoyer email de notification
            try {
                $emailService->sendLeaveRequestEmail(
                    $timeOff->getId(),
                    $user->getPrenom() . ' ' . $user->getNom(),
                    $startDate,
                    $endDate,
                    $reason ?? ''
                );
            } catch (\Exception $e) {
                error_log("Erreur lors de l'envoi de l'email de congé: " . $e->getMessage());
            }

            $this->addFlash('success', $this->translator->trans('flash.timeoff_submitted'));
            return $this->redirectToRoute('time_off_index');
        }

        return $this->render('time_off/new.html.twig', [
            'types' => TimeOff::TYPES,
        ]);
    }

    /**
     * Annuler une demande en attente
     */
    #[Route('/{id}/cancel', name: 'cancel', methods: ['POST'])]
    public function cancel(TimeOff $timeOff, EntityManagerInterface $em, Request $request): Response
    {
        // Vérifier que c'est bien la demande de l'utilisateur
        if ($timeOff->getUser() !== $this->getUser()) {
            $this->addFlash('danger', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('time_off_index');
        }

        // Seules les demandes en attente peuvent être annulées
        if (!$timeOff->isPending()) {
            $this->addFlash('danger', $this->translator->trans('flash.timeoff_not_pending'));
            return $this->redirectToRoute('time_off_index');
        }

        if (!$this->isCsrfTokenValid('timeoff_cancel_' . $timeOff->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('time_off_index');
        }

        $timeOff->cancel();
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.cancelled'));
        return $this->redirectToRoute('time_off_index');
    }

    /**
     * Liste des demandes en attente (admin/chef)
     */
    #[Route('/pending', name: 'pending', methods: ['GET'])]
    #[IsGranted(Permission::TIMEOFF_APPROVE)]
    public function pending(TimeOffRepository $repo): Response
    {
        $pendingRequests = $repo->findPending();

        return $this->render('time_off/pending.html.twig', [
            'pendingRequests' => $pendingRequests,
        ]);
    }

    /**
     * Approuver une demande
     */
    #[Route('/{id}/approve', name: 'approve', methods: ['POST'])]
    #[IsGranted(Permission::TIMEOFF_APPROVE)]
    public function approve(TimeOff $timeOff, EntityManagerInterface $em, Request $request): Response
    {
        if (!$timeOff->isPending()) {
            $this->addFlash('danger', $this->translator->trans('flash.timeoff_already_processed'));
            return $this->redirectToRoute('time_off_pending');
        }

        if (!$this->isCsrfTokenValid('timeoff_approve_' . $timeOff->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('time_off_pending');
        }

        $timeOff->approve($this->getUser());
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.timeoff_approved', [
            '%name%' => $timeOff->getUser()->getPrenom(),
            '%days%' => $timeOff->getDaysCount()
        ]));

        return $this->redirectToRoute('time_off_pending');
    }

    /**
     * Refuser une demande
     */
    #[Route('/{id}/reject', name: 'reject', methods: ['POST'])]
    #[IsGranted(Permission::TIMEOFF_APPROVE)]
    public function reject(TimeOff $timeOff, EntityManagerInterface $em, Request $request): Response
    {
        if (!$timeOff->isPending()) {
            $this->addFlash('danger', $this->translator->trans('flash.timeoff_already_processed'));
            return $this->redirectToRoute('time_off_pending');
        }

        if (!$this->isCsrfTokenValid('timeoff_reject_' . $timeOff->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', $this->translator->trans('flash.csrf_invalid'));
            return $this->redirectToRoute('time_off_pending');
        }

        $reason = $request->request->get('rejection_reason');
        $timeOff->reject($this->getUser(), $reason);
        $em->flush();

        $this->addFlash('warning', $this->translator->trans('flash.timeoff_rejected', [
            '%name%' => $timeOff->getUser()->getPrenom()
        ]));

        return $this->redirectToRoute('time_off_pending');
    }

    /**
     * Voir les détails d'une demande
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(TimeOff $timeOff): Response
    {
        // Seul l'utilisateur, un chef ou un admin peut voir les détails
        if ($timeOff->getUser() !== $this->getUser() && !$this->isGranted(Permission::TIMEOFF_APPROVE)) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('time_off/show.html.twig', [
            'timeOff' => $timeOff,
        ]);
    }

    /**
     * Statistiques annuelles (admin/chef)
     */
    #[Route('/stats/annual/{year}', name: 'stats_annual', methods: ['GET'])]
    #[IsGranted(Permission::TIMEOFF_APPROVE)]
    public function statsAnnual(int $year, TimeOffRepository $repo): Response
    {
        // Récupérer tous les congés approuvés de l'année
        $start = new \DateTime("$year-01-01");
        $end = new \DateTime("$year-12-31");

        $timeOffs = $repo->findApprovedForPeriod($start, $end);

        // Agréger par type et par agent
        $statsByUser = [];
        $statsByType = [];

        foreach ($timeOffs as $timeOff) {
            $userId = $timeOff->getUser()->getId();
            $type = $timeOff->getType();
            $days = $timeOff->getDaysCount();

            if (!isset($statsByUser[$userId])) {
                $statsByUser[$userId] = [
                    'user' => $timeOff->getUser(),
                    'total' => 0,
                    'byType' => [],
                ];
            }

            $statsByUser[$userId]['total'] += $days;
            $statsByUser[$userId]['byType'][$type] = ($statsByUser[$userId]['byType'][$type] ?? 0) + $days;

            $statsByType[$type] = ($statsByType[$type] ?? 0) + $days;
        }

        return $this->render('time_off/stats_annual.html.twig', [
            'year' => $year,
            'statsByUser' => $statsByUser,
            'statsByType' => $statsByType,
            'types' => TimeOff::TYPES,
        ]);
    }
}
