<?php

namespace App\Controller;

use App\Form\MainLogEntryType;
use App\Service\ActionLoggerService;
use App\Service\MainLogManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MainLogController extends AbstractController
{
    #[Route('/main-courante', name: 'mainlog_current', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function current(Request $request, MainLogManager $manager, ActionLoggerService $actionLogger): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        // ✅ CORRECTION ICI : $manager au lieu de $mainLogManager
        $mainLog = $manager->getOrCreateCurrentMainLog($user);

        // Formulaire nouvelle entrée (manuel)
        $entry = new \App\Entity\MainLogEntry();
        $entry->setAuthor($user);

        $form = $this->createForm(MainLogEntryType::class, $entry, [
            'action' => $this->generateUrl('mainlog_current'),
        ]);
        $form->handleRequest($request);

        if ($mainLog->isClosed()) {
            return $this->render('mainlog/current.html.twig', [
                'mainLog' => $mainLog,
                'form' => null,
                'now' => new \DateTimeImmutable(),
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

    #[Route('/main-courante/cloturer', name: 'mainlog_close', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function close(MainLogManager $manager, ActionLoggerService $actionLogger): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        // ✅ CORRECTION ICI AUSSI
        $mainLog = $manager->getOrCreateCurrentMainLog($user);
        $manager->close($mainLog, $user);

        // Logger l'action
        $actionLogger->log(
            ActionLoggerService::ACTION_UPDATE,
            "Clôture de la main courante",
            'MainLog',
            $mainLog->getId()
        );

        return $this->redirectToRoute('mainlog_current');
    }
}
