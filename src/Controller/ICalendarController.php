<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PlanningShiftRepository;
use App\Repository\TimeOffRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use App\Service\ICalendarService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/icalendar', name: 'icalendar_')]
class ICalendarController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * Génère ou régénère un token ICS pour l'utilisateur connecté
     */
    #[Route('/generate-token', name: 'generate_token', methods: ['POST'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function generateToken(
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $user->generateIcsToken();
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.ics_token_generated'));

        return $this->redirectToRoute('app_profile_planning');
    }

    /**
     * Export iCalendar public (nécessite un token)
     * Compatible avec Google Calendar, Outlook, Apple Calendar
     */
    #[Route('/export/{userId}/{token}', name: 'export', methods: ['GET'])]
    public function export(
        int $userId,
        string $token,
        UserRepository $userRepo,
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo,
        ICalendarService $icsService
    ): Response {
        $user = $userRepo->find($userId);

        if (!$user || $user->getIcsToken() !== $token) {
            throw $this->createNotFoundException('Lien iCalendar invalide ou expiré.');
        }

        // Récupérer les données sur une période de 1 an (6 mois avant, 6 mois après)
        $start = new \DateTimeImmutable('-6 months');
        $end = new \DateTimeImmutable('+6 months');

        $shifts = $shiftRepo->findForAgentBetween($user, $start, $end);
        $timeOffs = $timeOffRepo->findForUserAndPeriod($user, $start, $end);

        // Générer le fichier iCalendar
        $icsContent = $icsService->generateCalendar($user, $shifts, $timeOffs);

        // Retourner la réponse avec les bons headers pour l'abonnement
        $response = new Response($icsContent);
        $response->headers->set('Content-Type', 'text/calendar; charset=utf-8');
        $response->headers->set('Content-Disposition', 'inline'); // inline pour abonnement, pas attachment
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    /**
     * Téléchargement direct du fichier iCalendar (pour l'utilisateur connecté)
     */
    #[Route('/download', name: 'download', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function download(
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo,
        ICalendarService $icsService
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // Récupérer les données sur une période de 1 an
        $start = new \DateTimeImmutable('-6 months');
        $end = new \DateTimeImmutable('+6 months');

        $shifts = $shiftRepo->findForAgentBetween($user, $start, $end);
        $timeOffs = $timeOffRepo->findForUserAndPeriod($user, $start, $end);

        // Générer le fichier iCalendar
        $icsContent = $icsService->generateCalendar($user, $shifts, $timeOffs);

        // Retourner la réponse
        $response = new Response($icsContent);
        $response->headers->set('Content-Type', 'text/calendar; charset=utf-8');
        $response->headers->set('Content-Disposition', sprintf(
            'attachment; filename="planning-%s-%s.ics"',
            strtolower($user->getPrenom()),
            strtolower($user->getNom())
        ));

        return $response;
    }

    /**
     * Page d'aide pour l'abonnement iCalendar
     */
    #[Route('/help', name: 'help', methods: ['GET'])]
    #[IsGranted(Permission::PLANNING_VIEW)]
    public function help(): Response
    {
        return $this->render('icalendar/help.html.twig');
    }
}
