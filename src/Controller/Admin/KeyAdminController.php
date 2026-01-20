<?php

namespace App\Controller\Admin;

use App\Entity\Key;
use App\Form\KeyType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/cles')]
#[IsGranted(Permission::KEY_ADMIN_VIEW)]
class KeyAdminController extends AbstractController
{
    #[Route('', name: 'admin_key_index')]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('admin/key/index.html.twig', [
            'keys' => $em->getRepository(Key::class)->findBy([], ['number' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_key_new')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $key = new Key();
        $form = $this->createForm(KeyType::class, $key);

        $form->handleRequest($request);
        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                $em->persist($key);
                $em->flush();

                $this->addFlash('success', 'La clé a été ajoutée avec succès.');

                return $this->redirectToRoute('admin_key_index');
            } else {
                $this->addFlash('error', 'Impossible d’enregistrer la clé : elle existe déjà.');
            }
        }

        return $this->render('admin/key/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Créer une clé',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_key_edit')]
    public function edit(Key $key, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(KeyType::class, $key);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Clé modifiée.');
            return $this->redirectToRoute('admin_key_index');
        }

        return $this->render('admin/key/form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Modifier la clé',
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_key_delete', methods: ['POST'])]
    public function delete(Key $key, EntityManagerInterface $em, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete_key_'.$key->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if (!$key->isAvailable()) {
            $this->addFlash('danger', 'Impossible de supprimer une clé actuellement prêtée.');
            return $this->redirectToRoute('admin_key_index');
        }

        $em->remove($key);
        $em->flush();

        $this->addFlash('success', 'Clé supprimée.');
        return $this->redirectToRoute('admin_key_index');
    }
}
