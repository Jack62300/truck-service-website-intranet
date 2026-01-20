<?php

namespace App\Controller;

use App\Entity\EntryLog;
use App\Form\EntryLogType;
use App\Repository\EntryLogRepository;
use App\Security\Permission;
use App\Service\EntryLogService;
use App\Service\MainLogManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/entry-log')]
#[IsGranted(Permission::ENTRY_LOG_VIEW)]
final class EntryLogController extends AbstractController
{
    #[Route('', name: 'entry_log_index', methods: ['GET'])]
    public function index(EntryLogRepository $repo): Response
    {
        return $this->render('entry_log/index.html.twig', [
            'entries' => $repo->findPresent(),
        ]);
    }

    #[Route('/new', name: 'entry_log_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        MainLogManager $mainLogManager
    ): Response {
        $entry = new EntryLog();
        $form = $this->createForm(EntryLogType::class, $entry);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // 1️⃣ Persistance de l’entrée
            $em->persist($entry);
            $em->flush();

            // 2️⃣ Enregistrement dans la main courante (COMME IncidentReport)
            $user = $this->getUser();

            $mainLog = $mainLogManager->getOrCreateCurrentMainLog($user);

            $description = sprintf(
                "[ENTRÉE %s]\n%s %s (%s)\nMotif : %s\nVéhicule : %s (%s)\nBadge visiteur : %s",
                $entry->getTypeEntree(),
                strtoupper($entry->getNom()),
                $entry->getPrenom(),
                $entry->getFonction(),
                $entry->getMotif(),
                $entry->getModeleVehicule(),
                $entry->getPlaque(),
                $entry->isBadgeVisiteur() ? 'OUI' : 'NON'
            );

            $mainLogManager->addEntry(
                $mainLog,
                $user,
                $description,
                true // automatique
            );

            return $this->redirectToRoute('entry_log_index');
        }

        return $this->render('entry_log/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/exit/{id}', name: 'entry_log_exit', methods: ['POST'])]
    public function exit(
        EntryLog $entry,
        Request $request,
        EntryLogService $entryLogService,
        MainLogManager $mainLogManager
    ): Response {
        // 1️⃣ Sortie métier
        $badgeRestitue = $request->request->get('badgeRestitue');

        $entryLogService->markAsExit(
            $entry,
            $badgeRestitue !== null ? (bool) $badgeRestitue : null
        );

        // 2️⃣ Enregistrement dans la main courante (COMME IncidentReport)
        $user = $this->getUser();

        $mainLog = $mainLogManager->getOrCreateCurrentMainLog($user);

        $description = sprintf(
            "[SORTIE %s]\n%s %s\nBadge restitué : %s",
            $entry->getTypeEntree(),
            strtoupper($entry->getNom()),
            $entry->getPrenom(),
            $entry->isBadgeRestitue() ? 'OUI' : 'NON'
        );

        $mainLogManager->addEntry(
            $mainLog,
            $user,
            $description,
            true
        );

        return $this->redirectToRoute('entry_log_index');
    }
}
