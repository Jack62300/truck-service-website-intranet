<?php

namespace App\Controller\Admin;

use App\Entity\Fonction;
use App\Form\Admin\FonctionType;
use App\Repository\FonctionRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/admin/fonctions')]
#[IsGranted(Permission::ADMIN_SETTINGS)]
class FonctionAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }

    #[Route('', name: 'admin_fonctions_index', methods: ['GET'])]
    public function index(FonctionRepository $repo): Response
    {
        return $this->render('admin/fonctions/index.html.twig', [
            'fonctions' => $repo->findBy([], ['label' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_fonctions_new', methods: ['GET','POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $fonction = new Fonction();
        $fonction->setActive(true);

        $form = $this->createForm(FonctionType::class, $fonction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($fonction);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_fonctions_index');
        }

        return $this->render('admin/fonctions/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_fonctions_edit', methods: ['GET','POST'])]
    public function edit(Fonction $fonction, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FonctionType::class, $fonction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_fonctions_index');
        }

        return $this->render('admin/fonctions/edit.html.twig', [
            'fonction' => $fonction,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_fonctions_delete', methods: ['POST'])]
    public function delete(Fonction $fonction, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_fonction_' . $fonction->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // Politique “propre” : si tu veux éviter les erreurs de FK, préfère désactiver au lieu de supprimer.
        $em->remove($fonction);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_fonctions_index');
    }
}
