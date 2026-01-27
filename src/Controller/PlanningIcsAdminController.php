<?php

namespace App\Controller;

use App\Entity\PlanningCalendarToken;
use App\Repository\PlanningCalendarTokenRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/planning/ics')]
#[IsGranted(Permission::PLANNING_EXPORT)]
class PlanningIcsAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('', name: 'planning_ics_admin')]
    public function index(
        UserRepository $userRepo,
        PlanningCalendarTokenRepository $tokenRepo
    ): Response {
        $users = $userRepo->findBy(['isActive' => true], ['nom' => 'ASC']);
        $tokens = [];

        foreach ($users as $user) {
            $tokens[$user->getId()] = $tokenRepo->findOneBy([
                'user' => $user,
                'enabled' => true
            ]);
        }

        return $this->render('planning/admin_ics.html.twig', [
            'users' => $users,
            'tokens' => $tokens,
        ]);
    }

    #[Route('/generate/{id}', name: 'planning_ics_generate', methods: ['POST'])]
    public function generate(
        int $id,
        UserRepository $userRepo,
        PlanningCalendarTokenRepository $tokenRepo,
        EntityManagerInterface $em
    ): RedirectResponse {
        $user = $userRepo->find($id);
        if (!$user) {
            throw $this->createNotFoundException();
        }

        // Désactiver l'ancien token
        $existing = $tokenRepo->findOneBy(['user' => $user, 'enabled' => true]);
        if ($existing) {
            $existing->setEnabled(false);
        }

        $token = (new PlanningCalendarToken())->setUser($user);
        $em->persist($token);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.ics_link_generated', [
            '%name%' => $user->getPrenom().' '.$user->getNom(),
        ]));

        return $this->redirectToRoute('planning_ics_admin');
    }

    #[Route('/disable/{id}', name: 'planning_ics_disable', methods: ['POST'])]
    public function disable(
        int $id,
        PlanningCalendarTokenRepository $tokenRepo,
        EntityManagerInterface $em
    ): RedirectResponse {
        $token = $tokenRepo->find($id);
        if ($token) {
            $token->setEnabled(false);
            $em->flush();
        }

        $this->addFlash('success', $this->translator->trans('flash.ics_link_disabled'));

        return $this->redirectToRoute('planning_ics_admin');
    }
}
