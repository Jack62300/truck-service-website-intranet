<?php

namespace App\Controller;

use App\Entity\BonIntervention;
use App\Form\BonInterventionType;
use App\Repository\BonInterventionRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/bon-intervention')]
#[IsGranted(Permission::BON_INTERVENTION_VIEW)]
class BonInterventionController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('/nouveau', name: 'bon_intervention_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $bon = new BonIntervention();
        $bon->setAgent($this->getUser());

        $form = $this->createForm(BonInterventionType::class, $bon, ['is_admin' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $bon->setCreatedBy($this->getUser());
            $bon->setStatus(BonIntervention::STATUS_COMPLETED);

            $em->persist($bon);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('bon_intervention_success', ['id' => $bon->getId()]);
        }

        return $this->render('bon_intervention/new.html.twig', [
            'form' => $form->createView(),
            'bon' => $bon,
        ]);
    }

    #[Route('/succes/{id}', name: 'bon_intervention_success', methods: ['GET'])]
    public function success(BonIntervention $bon): Response
    {
        // Verify the user is the agent or an admin
        if ($bon->getAgent() !== $this->getUser() && !$this->isGranted(Permission::BON_INTERVENTION_ADMIN)) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à ce bon d\'intervention.');
        }

        return $this->render('bon_intervention/success.html.twig', [
            'bon' => $bon,
        ]);
    }

    #[Route('/mes-interventions', name: 'bon_intervention_my_list', methods: ['GET'])]
    public function myList(BonInterventionRepository $repository): Response
    {
        $bons = $repository->findByAgent($this->getUser(), 50);

        return $this->render('bon_intervention/my_list.html.twig', [
            'bons' => $bons,
        ]);
    }
}
