<?php

namespace App\Controller;

use App\Form\MainLogEntryType;
use App\Service\MainLogManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MainLogController extends AbstractController
{
    #[Route('/main-courante', name: 'mainlog_current', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function current(
        Request $request,
        MainLogManager $manager,
        EntityManagerInterface $em
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        $mainLog = $manager->getOrCreateCurrentMainLog($user);

        // Entrée (manuel)
        $entry = new \App\Entity\MainLogEntry();
        $entry->setAuthor($user);

        $form = $this->createForm(MainLogEntryType::class, $entry, [
            'action' => $this->generateUrl('mainlog_current'),
        ]);
        $form->handleRequest($request);

        if ($mainLog->isClosed()) {
            // Main courante clôturée : afficher en lecture seule
            return $this->render('mainlog/current.html.twig', [
                'mainLog' => $mainLog,
                'form' => null,
                'now' => new \DateTimeImmutable(),
            ]);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->addEntry($mainLog, $user, $entry->getDescription(), false, null);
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
    public function close(MainLogManager $manager): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        $mainLog = $manager->getOrCreateCurrentMainLog($user);
        $manager->close($mainLog, $user);

        return $this->redirectToRoute('mainlog_current');
    }
}
