<?php

namespace App\Controller\Admin;

use App\Entity\ScheduledRound;
use App\Form\ScheduledRoundType;
use App\Repository\ScheduledRoundRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/scheduled-rounds')]
#[IsGranted(Permission::PATROL_ADMIN_EDIT)]
class ScheduledRoundAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('', name: 'admin_scheduled_rounds')]
    public function index(ScheduledRoundRepository $repo): Response
    {
        $scheduledRounds = $repo->createQueryBuilder('sr')
            ->leftJoin('sr.route', 'r')
            ->addSelect('r')
            ->orderBy('sr.scheduledTime', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/scheduled_round/index.html.twig', [
            'scheduledRounds' => $scheduledRounds,
        ]);
    }

    #[Route('/new', name: 'admin_scheduled_round_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $scheduledRound = new ScheduledRound();
        $scheduledRound->setIsActive(true);

        $form = $this->createForm(ScheduledRoundType::class, $scheduledRound);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $scheduledRound->setCreatedBy($this->getUser());
            $em->persist($scheduledRound);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));

            return $this->redirectToRoute('admin_scheduled_rounds');
        }

        return $this->render('admin/scheduled_round/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Créer une ronde planifiée',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_scheduled_round_edit')]
    public function edit(ScheduledRound $scheduledRound, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ScheduledRoundType::class, $scheduledRound);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_scheduled_rounds');
        }

        return $this->render('admin/scheduled_round/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Modifier la ronde planifiée',
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_scheduled_round_toggle', methods: ['POST'])]
    public function toggle(ScheduledRound $scheduledRound, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('toggle_scheduled_round_'.$scheduledRound->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $scheduledRound->setIsActive(!$scheduledRound->isActive());
        $em->flush();

        $status = $scheduledRound->isActive() ? 'flash.activated' : 'flash.deactivated';
        $this->addFlash('success', $this->translator->trans($status));

        return $this->redirectToRoute('admin_scheduled_rounds');
    }

    #[Route('/{id}/delete', name: 'admin_scheduled_round_delete', methods: ['POST'])]
    public function delete(ScheduledRound $scheduledRound, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete_scheduled_round_'.$scheduledRound->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($scheduledRound);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_scheduled_rounds');
    }
}
