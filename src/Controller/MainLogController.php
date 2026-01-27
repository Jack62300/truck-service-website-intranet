<?php

namespace App\Controller;

use App\Entity\ShiftConfiguration;
use App\Form\MainLogEntryType;
use App\Security\Permission;
use App\Service\ActionLoggerService;
use App\Service\MainLogManager;
use App\Service\ShiftResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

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
    public function close(MainLogManager $manager, ActionLoggerService $actionLogger): Response
    {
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

        $manager->close($mainLog, $user);

        // Logger l'action
        $actionLogger->log(
            ActionLoggerService::ACTION_UPDATE,
            "Clôture de la main courante",
            'MainLog',
            $mainLog->getId()
        );

        $this->addFlash('success', $this->translator->trans('flash.mainlog_closed'));

        return $this->redirectToRoute('mainlog_current');
    }
}
