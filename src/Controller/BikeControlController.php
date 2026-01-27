<?php

namespace App\Controller;

use App\Entity\BikeControl;
use App\Repository\BikeControlRepository;
use App\Repository\ShiftConfigurationRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

#[Route('/bike-control')]
#[IsGranted(Permission::BIKE_CONTROL_VIEW)]
class BikeControlController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BikeControlRepository $bikeControlRepo,
        private readonly ShiftConfigurationRepository $shiftConfigRepo,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * Page principale avec historique
     */
    #[Route('', name: 'bike_control_index', methods: ['GET'])]
    public function index(): Response
    {
        // Historique des sessions de contrôle
        $sessions = $this->bikeControlRepo->findSessionsGrouped(30);

        return $this->render('bike_control/index.html.twig', [
            'sessions' => $sessions,
            'bikeParts' => BikeControl::PARTS,
        ]);
    }

    /**
     * Démarre une nouvelle session de contrôle
     */
    #[Route('/new', name: 'bike_control_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $shift = $request->request->get('shift');

            if (!in_array($shift, [BikeControl::SHIFT_DAY, BikeControl::SHIFT_NIGHT])) {
                $this->addFlash('danger', $this->translator->trans('flash.invalid_shift'));
                return $this->redirectToRoute('bike_control_index');
            }

            // Génère un ID de session unique
            $sessionId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
            $today = new \DateTime('today');

            // Crée les entrées pour les 30 vélos (en pending)
            for ($i = 1; $i <= 30; $i++) {
                $control = new BikeControl();
                $control->setControlledBy($this->getUser());
                $control->setShift($shift);
                $control->setBikeNumber($i);
                $control->setSessionId($sessionId);
                $control->setControlDate($today);
                $control->setStatus(BikeControl::STATUS_PENDING);

                $this->em->persist($control);
            }

            $this->em->flush();

            return $this->redirectToRoute('bike_control_session', ['sessionId' => $sessionId]);
        }

        // Initialise et récupère les configurations de postes
        $this->shiftConfigRepo->initializeDefaults();
        $shifts = $this->shiftConfigRepo->findAllIndexedByType();

        return $this->render('bike_control/new.html.twig', [
            'shifts' => $shifts,
        ]);
    }

    /**
     * Page de contrôle d'une session
     */
    #[Route('/session/{sessionId}', name: 'bike_control_session', methods: ['GET'])]
    public function session(string $sessionId): Response
    {
        $controls = $this->bikeControlRepo->findBySession($sessionId);

        if (empty($controls)) {
            $this->addFlash('danger', $this->translator->trans('flash.session_not_found'));
            return $this->redirectToRoute('bike_control_index');
        }

        // Vérifie que l'utilisateur est bien le propriétaire de la session
        $firstControl = $controls[0];
        if ($firstControl->getControlledBy() !== $this->getUser() && !$this->isGranted(Permission::CONTROLE_ADMIN)) {
            $this->addFlash('danger', $this->translator->trans('flash.access_denied'));
            return $this->redirectToRoute('bike_control_index');
        }

        return $this->render('bike_control/session.html.twig', [
            'controls' => $controls,
            'sessionId' => $sessionId,
            'shift' => $firstControl->getShift(),
            'bikeParts' => BikeControl::PARTS,
        ]);
    }

    /**
     * API: Valider un vélo (OK ou avec problèmes)
     */
    #[Route('/api/validate/{id}', name: 'bike_control_validate', methods: ['POST'])]
    public function validate(BikeControl $control, Request $request): JsonResponse
    {
        // Vérifie que l'utilisateur est le propriétaire
        if ($control->getControlledBy() !== $this->getUser() && !$this->isGranted(Permission::CONTROLE_ADMIN)) {
            return $this->json(['success' => false, 'error' => 'Non autorisé'], 403);
        }

        $data = json_decode($request->getContent(), true);
        $status = $data['status'] ?? null;
        $issues = $data['issues'] ?? [];
        $notes = $data['notes'] ?? null;

        if ($status === 'ok') {
            $control->markAsOk();
        } elseif ($status === 'issues' && !empty($issues)) {
            $control->markWithIssues($issues);
        } else {
            return $this->json(['success' => false, 'error' => 'Données invalides'], 400);
        }

        if ($notes) {
            $control->setNotes($notes);
        }

        $this->em->flush();

        return $this->json([
            'success' => true,
            'control' => [
                'id' => $control->getId(),
                'bikeNumber' => $control->getBikeNumber(),
                'status' => $control->getStatus(),
                'statusLabel' => $control->getStatusLabel(),
                'statusBadgeClass' => $control->getStatusBadgeClass(),
                'issues' => $control->getIssues(),
                'issuesLabels' => $control->getIssuesLabels(),
                'controlledAt' => $control->getControlledAt()->format('H:i'),
            ],
        ]);
    }

    /**
     * Voir le détail d'une session
     */
    #[Route('/session/{sessionId}/detail', name: 'bike_control_session_detail', methods: ['GET'])]
    public function sessionDetail(string $sessionId): Response
    {
        $controls = $this->bikeControlRepo->findBySession($sessionId);

        if (empty($controls)) {
            $this->addFlash('danger', $this->translator->trans('flash.session_not_found'));
            return $this->redirectToRoute('bike_control_index');
        }

        return $this->render('bike_control/detail.html.twig', [
            'controls' => $controls,
            'sessionId' => $sessionId,
            'bikeParts' => BikeControl::PARTS,
        ]);
    }

    /**
     * Export PDF des problèmes d'une session
     */
    #[Route('/session/{sessionId}/pdf', name: 'bike_control_session_pdf', methods: ['GET'])]
    public function exportPdf(string $sessionId, Environment $twig, Pdf $pdf): Response
    {
        $controls = $this->bikeControlRepo->findBySession($sessionId);

        if (empty($controls)) {
            $this->addFlash('danger', $this->translator->trans('flash.session_not_found'));
            return $this->redirectToRoute('bike_control_index');
        }

        $firstControl = $controls[0];

        // Filtre uniquement les vélos avec problèmes
        $bikesWithIssues = array_filter($controls, fn($c) => $c->getStatus() === BikeControl::STATUS_ISSUES);

        // Stats
        $okCount = count(array_filter($controls, fn($c) => $c->getStatus() === BikeControl::STATUS_OK));
        $issuesCount = count($bikesWithIssues);
        $pendingCount = count(array_filter($controls, fn($c) => $c->getStatus() === BikeControl::STATUS_PENDING));

        $html = $twig->render('bike_control/pdf/issues_report.html.twig', [
            'controls' => $controls,
            'bikesWithIssues' => $bikesWithIssues,
            'firstControl' => $firstControl,
            'okCount' => $okCount,
            'issuesCount' => $issuesCount,
            'pendingCount' => $pendingCount,
            'bikeParts' => BikeControl::PARTS,
        ]);

        $pdfContent = $pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'page-size' => 'A4',
            'margin-top' => 15,
            'margin-bottom' => 15,
            'margin-left' => 15,
            'margin-right' => 15,
        ]);

        $filename = sprintf('controle-velos-%s-%s.pdf',
            $firstControl->getControlDate()->format('Y-m-d'),
            $firstControl->getShift()
        );

        return new Response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
