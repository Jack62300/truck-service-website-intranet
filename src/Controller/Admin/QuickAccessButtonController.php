<?php

namespace App\Controller\Admin;

use App\Entity\QuickAccessButton;
use App\Form\QuickAccessButtonType;
use App\Repository\QuickAccessButtonRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/quick-access')]
#[IsGranted(Permission::QUICK_ACCESS_MANAGE)]
class QuickAccessButtonController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private QuickAccessButtonRepository $repository,
        private SluggerInterface $slugger,
    ) {
    }

    #[Route('', name: 'admin_quick_access_index', methods: ['GET'])]
    public function index(): Response
    {
        $buttons = $this->repository->findAllOrdered();

        return $this->render('admin/quick_access/index.html.twig', [
            'buttons' => $buttons,
        ]);
    }

    #[Route('/new', name: 'admin_quick_access_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $button = new QuickAccessButton();
        $button->setPosition($this->repository->getMaxPosition() + 1);

        $form = $this->createForm(QuickAccessButtonType::class, $button);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $logoFile = $form->get('logoFile')->getData();

            if ($logoFile) {
                $newFilename = $this->uploadLogo($logoFile);
                if ($newFilename) {
                    $button->setLogo($newFilename);
                }
            }

            $this->entityManager->persist($button);
            $this->entityManager->flush();

            $this->addFlash('success', 'quick_access.flash.created');

            return $this->redirectToRoute('admin_quick_access_index');
        }

        return $this->render('admin/quick_access/form.html.twig', [
            'form' => $form,
            'button' => $button,
            'is_edit' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_quick_access_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, QuickAccessButton $button): Response
    {
        $form = $this->createForm(QuickAccessButtonType::class, $button);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $logoFile = $form->get('logoFile')->getData();

            if ($logoFile) {
                // Supprimer l'ancien logo
                if ($button->getLogo()) {
                    $this->deleteLogo($button->getLogo());
                }

                $newFilename = $this->uploadLogo($logoFile);
                if ($newFilename) {
                    $button->setLogo($newFilename);
                }
            }

            $button->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            $this->addFlash('success', 'quick_access.flash.updated');

            return $this->redirectToRoute('admin_quick_access_index');
        }

        return $this->render('admin/quick_access/form.html.twig', [
            'form' => $form,
            'button' => $button,
            'is_edit' => true,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_quick_access_delete', methods: ['POST'])]
    public function delete(Request $request, QuickAccessButton $button): Response
    {
        if ($this->isCsrfTokenValid('delete' . $button->getId(), $request->request->get('_token'))) {
            // Supprimer le logo
            if ($button->getLogo()) {
                $this->deleteLogo($button->getLogo());
            }

            $this->entityManager->remove($button);
            $this->entityManager->flush();

            $this->addFlash('success', 'quick_access.flash.deleted');
        }

        return $this->redirectToRoute('admin_quick_access_index');
    }

    #[Route('/{id}/toggle', name: 'admin_quick_access_toggle', methods: ['POST'])]
    public function toggle(Request $request, QuickAccessButton $button): Response
    {
        if ($this->isCsrfTokenValid('toggle' . $button->getId(), $request->request->get('_token'))) {
            $button->setIsActive(!$button->isActive());
            $button->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            $status = $button->isActive() ? 'activated' : 'deactivated';
            $this->addFlash('success', 'quick_access.flash.' . $status);
        }

        return $this->redirectToRoute('admin_quick_access_index');
    }

    private function uploadLogo($logoFile): ?string
    {
        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/quick_access';

        // Créer le dossier s'il n'existe pas
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $originalFilename = pathinfo($logoFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $newFilename = $safeFilename . '-' . uniqid() . '.' . $logoFile->guessExtension();

        try {
            $logoFile->move($uploadDir, $newFilename);
            return $newFilename;
        } catch (FileException $e) {
            $this->addFlash('error', 'quick_access.flash.upload_error');
            return null;
        }
    }

    private function deleteLogo(string $filename): void
    {
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/quick_access/' . $filename;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}
