<?php

namespace App\Controller;

use App\Entity\BikeControl;
use App\Repository\BikeControlRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/bike-control')]
#[IsGranted('ROLE_USER')]
class BikeControlController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BikeControlRepository $bikeControlRepo,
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
                $this->addFlash('danger', 'Poste invalide.');
                return $this->redirectToRoute('bike_control_index');
            }

            // Génère un ID de session unique
            $sessionId = Uuid::v4()->toRfc4122();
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

        return $this->render('bike_control/new.html.twig');
    }

    /**
     * Page de contrôle d'une session
     */
    #[Route('/session/{sessionId}', name: 'bike_control_session', methods: ['GET'])]
    public function session(string $sessionId): Response
    {
        $controls = $this->bikeControlRepo->findBySession($sessionId);

        if (empty($controls)) {
            $this->addFlash('danger', 'Session non trouvée.');
            return $this->redirectToRoute('bike_control_index');
        }

        // Vérifie que l'utilisateur est bien le propriétaire de la session
        $firstControl = $controls[0];
        if ($firstControl->getControlledBy() !== $this->getUser() && !$this->isGranted('ROLE_CHEF_EQUIPE')) {
            $this->addFlash('danger', 'Accès non autorisé.');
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
        if ($control->getControlledBy() !== $this->getUser() && !$this->isGranted('ROLE_CHEF_EQUIPE')) {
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
            $this->addFlash('danger', 'Session non trouvée.');
            return $this->redirectToRoute('bike_control_index');
        }

        return $this->render('bike_control/detail.html.twig', [
            'controls' => $controls,
            'sessionId' => $sessionId,
            'bikeParts' => BikeControl::PARTS,
        ]);
    }
}
