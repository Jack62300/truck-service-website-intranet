<?php

namespace App\Controller;

use App\Entity\ShiftConfiguration;
use App\Form\MainLogEntryType;
use App\Security\Permission;
use App\Service\ActionLoggerService;
use App\Service\EmailNotificationService;
use App\Service\MainLogManager;
use App\Service\ShiftResolver;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

class MainLogController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('/main-courante', name: 'mainlog_current', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::MAINLOG_VIEW)]
    public function current(
        Request $request,
        MainLogManager $manager,
        ShiftResolver $shiftResolver,
        ActionLoggerService $actionLogger
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        // Vérifie s'il y a un log actif non clôturé
        $mainLog = $manager->getActiveMainLog($user);

        // Si pas de log actif, affiche la sélection du poste
        if (!$mainLog) {
            $shifts = $shiftResolver->getAllShifts();

            return $this->render('mainlog/select_shift.html.twig', [
                'shifts' => $shifts,
            ]);
        }

        // Formulaire nouvelle entrée (manuel)
        $entry = new \App\Entity\MainLogEntry();
        $entry->setAuthor($user);

        $form = $this->createForm(MainLogEntryType::class, $entry, [
            'action' => $this->generateUrl('mainlog_current'),
        ]);
        $form->handleRequest($request);

        if ($mainLog->isClosed()) {
            // Log clôturé -> affiche la sélection du poste
            $shifts = $shiftResolver->getAllShifts();

            return $this->render('mainlog/select_shift.html.twig', [
                'shifts' => $shifts,
            ]);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->addEntry(
                $mainLog,
                $user,
                $entry->getDescription(),
                false,
                null
            );

            // Logger l'action
            $actionLogger->log(
                ActionLoggerService::ACTION_CREATE,
                "Ajout d'une entrée à la main courante",
                'MainLogEntry',
                null,
                $entry->getDescription()
            );

            return $this->redirectToRoute('mainlog_current');
        }

        return $this->render('mainlog/current.html.twig', [
            'mainLog' => $mainLog,
            'form' => $form->createView(),
            'now' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/main-courante/start', name: 'mainlog_start', methods: ['POST'])]
    #[IsGranted(Permission::MAINLOG_CREATE)]
    public function start(Request $request, MainLogManager $manager, ActionLoggerService $actionLogger): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        $shiftType = $request->request->get('shift');

        if (!in_array($shiftType, [ShiftConfiguration::SHIFT_DAY, ShiftConfiguration::SHIFT_NIGHT])) {
            $this->addFlash('danger', $this->translator->trans('flash.shift_invalid'));
            return $this->redirectToRoute('mainlog_current');
        }

        // Crée le log pour le poste choisi
        $mainLog = $manager->createMainLogForShift($user, $shiftType);

        // Logger l'action
        $actionLogger->log(
            ActionLoggerService::ACTION_CREATE,
            "Ouverture de la main courante - Poste " . $mainLog->getShiftName(),
            'MainLog',
            $mainLog->getId()
        );

        $this->addFlash('success', $this->translator->trans('flash.mainlog_opened', ['%shift%' => $mainLog->getShiftName()]));

        return $this->redirectToRoute('mainlog_current');
    }

    #[Route('/main-courante/cloturer', name: 'mainlog_close', methods: ['POST'])]
    #[IsGranted(Permission::MAINLOG_CLOSE)]
    public function close(
        MainLogManager $manager,
        ActionLoggerService $actionLogger,
        Environment $twig,
        Pdf $pdf,
        EmailNotificationService $emailService
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        $mainLog = $manager->getActiveMainLog($user);

        if (!$mainLog) {
            $this->addFlash('warning', $this->translator->trans('flash.mainlog_none_active'));
            return $this->redirectToRoute('mainlog_current');
        }

        // Récupérer les entrées avant la clôture
        $entries = $mainLog->getEntries()->toArray();
        // Trier par date croissante
        usort($entries, fn($a, $b) => $a->getCreatedAt() <=> $b->getCreatedAt());

        // Clôturer la main courante
        $manager->close($mainLog, $user);

        // Logger l'action
        $actionLogger->log(
            ActionLoggerService::ACTION_UPDATE,
            "Clôture de la main courante",
            'MainLog',
            $mainLog->getId()
        );

        // Générer le PDF
        try {
            $html = $twig->render('mainlog/pdf/report.html.twig', [
                'mainLog' => $mainLog,
                'entries' => $entries,
            ]);

            $pdfContent = $pdf->getOutputFromHtml($html, [
                'encoding' => 'utf-8',
                'page-size' => 'A4',
                'margin-top' => 15,
                'margin-bottom' => 15,
                'margin-left' => 15,
                'margin-right' => 15,
            ]);

            // Envoyer l'email
            $closedByName = $user->getPrenom() . ' ' . $user->getNom();

            $emailSent = $emailService->sendMainCouranteEmail(
                $mainLog->getId(),
                $mainLog->getShiftName(),
                $mainLog->getShiftStartAt(),
                $closedByName,
                count($entries),
                $pdfContent
            );

            if ($emailSent) {
                $this->addFlash('success', $this->translator->trans('flash.mainlog_closed') . ' Email envoyé avec succès.');
            } else {
                $this->addFlash('warning', $this->translator->trans('flash.mainlog_closed') . ' Aucun email envoyé (vérifiez la config des contacts email).');
            }
        } catch (\Exception $e) {
            error_log("[MainLog] Erreur lors de l'envoi de l'email: " . $e->getMessage());
            $this->addFlash('warning', $this->translator->trans('flash.mainlog_closed') . ' Erreur lors de l\'envoi de l\'email.');
        }

        return $this->redirectToRoute('mainlog_current');
    }
}
