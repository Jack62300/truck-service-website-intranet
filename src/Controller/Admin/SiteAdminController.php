<?php

namespace App\Controller\Admin;

use App\Entity\Site;
use App\Entity\SitePhoto;
use App\Form\SiteType;
use App\Repository\ClientRepository;
use App\Repository\SitePhotoRepository;
use App\Repository\SiteRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/sites')]
class SiteAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('', name: 'admin_sites_index', methods: ['GET'])]
    #[IsGranted(Permission::SITE_VIEW)]
    public function index(Request $request, SiteRepository $repository, ClientRepository $clientRepository): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $clientType = $request->query->get('client_type');
        $clientId = $request->query->get('client_id');
        $active = $request->query->get('active');
        $page = max(1, (int) $request->query->get('page', 1));

        $activeFilter = null;
        if ($active === '1') {
            $activeFilter = true;
        } elseif ($active === '0') {
            $activeFilter = false;
        }

        $data = $repository->searchPaginated(
            $query ?: null,
            $clientType ?: null,
            $clientId ? (int) $clientId : null,
            $activeFilter,
            $page,
            20
        );

        $counts = $repository->countByClientType();
        $clients = $clientRepository->findBy(['isActive' => true], ['name' => 'ASC']);

        return $this->render('admin/site/index.html.twig', [
            'sites' => $data['items'],
            'page' => $data['page'],
            'pages' => $data['pages'],
            'total' => $data['total'],
            'q' => $query,
            'client_type' => $clientType,
            'client_id' => $clientId,
            'active' => $active,
            'counts' => $counts,
            'clients' => $clients,
        ]);
    }

    #[Route('/new', name: 'admin_sites_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::SITE_EDIT)]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $site = new Site();
        $form = $this->createForm(SiteType::class, $site);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($site);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_sites_show', ['id' => $site->getId()]);
        }

        return $this->render('admin/site/form.html.twig', [
            'form' => $form->createView(),
            'site' => $site,
            'isNew' => true,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_sites_edit', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::SITE_EDIT)]
    public function edit(Site $site, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SiteType::class, $site);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_sites_index');
        }

        return $this->render('admin/site/form.html.twig', [
            'form' => $form->createView(),
            'site' => $site,
            'isNew' => false,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_sites_delete', methods: ['POST'])]
    #[IsGranted(Permission::SITE_DELETE)]
    public function delete(Site $site, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_site_' . $site->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('admin_sites_index');
        }

        // Check for bons d'intervention
        if ($site->getBonsIntervention()->count() > 0) {
            $this->addFlash('error', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('admin_sites_index');
        }

        $em->remove($site);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_sites_index');
    }

    #[Route('/{id}/toggle', name: 'admin_sites_toggle', methods: ['POST'])]
    #[IsGranted(Permission::SITE_EDIT)]
    public function toggle(Site $site, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle_site_' . $site->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('admin_sites_index');
        }

        $site->setIsActive(!$site->isActive());
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.updated'));
        return $this->redirectToRoute('admin_sites_index');
    }

    #[Route('/{id}', name: 'admin_sites_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted(Permission::SITE_VIEW)]
    public function show(Site $site): Response
    {
        return $this->render('admin/site/show.html.twig', [
            'site' => $site,
        ]);
    }

    #[Route('/search', name: 'admin_sites_search', methods: ['GET'])]
    #[IsGranted(Permission::SITE_VIEW)]
    public function search(Request $request, SiteRepository $repository): JsonResponse
    {
        $query = trim((string) $request->query->get('q', ''));

        if (strlen($query) < 2) {
            return new JsonResponse([]);
        }

        $sites = $repository->findForAutocomplete($query, 10);

        $results = array_map(fn(Site $s) => [
            'id' => $s->getId(),
            'name' => $s->getName(),
            'city' => $s->getCity(),
            'client' => $s->getClient()?->getName(),
            'clientType' => $s->getClientTypeLabel(),
        ], $sites);

        return new JsonResponse($results);
    }

    #[Route('/{id}/photos/upload', name: 'admin_sites_photo_upload', methods: ['POST'])]
    #[IsGranted(Permission::SITE_EDIT)]
    public function uploadPhoto(
        Site $site,
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        SitePhotoRepository $photoRepository
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('upload_site_photo_' . $site->getId(), $request->request->get('_token'))) {
            return new JsonResponse(['error' => 'Token CSRF invalide'], 403);
        }

        // Check max 20 photos
        if ($site->getPhotos()->count() >= 20) {
            return new JsonResponse(['error' => 'Maximum 20 photos par site'], 400);
        }

        $uploadedFile = $request->files->get('photo');
        if (!$uploadedFile) {
            return new JsonResponse(['error' => 'Aucun fichier envoyé'], 400);
        }

        // Validate file type
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($uploadedFile->getMimeType(), $allowedMimeTypes)) {
            return new JsonResponse(['error' => 'Type de fichier non autorisé (JPG, PNG, GIF, WebP uniquement)'], 400);
        }

        // Validate file size (max 5MB)
        if ($uploadedFile->getSize() > 5 * 1024 * 1024) {
            return new JsonResponse(['error' => 'Fichier trop volumineux (max 5 Mo)'], 400);
        }

        $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename . '-' . uniqid() . '.' . $uploadedFile->guessExtension();

        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/sites';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        try {
            $uploadedFile->move($uploadDir, $newFilename);
        } catch (FileException $e) {
            return new JsonResponse(['error' => 'Erreur lors de l\'upload: ' . $e->getMessage()], 500);
        }

        $photo = new SitePhoto();
        $photo->setSite($site);
        $photo->setFilename($newFilename);
        $photo->setOriginalName($uploadedFile->getClientOriginalName());
        $photo->setPosition($photoRepository->getNextPosition($site->getId()));

        $em->persist($photo);
        $em->flush();

        return new JsonResponse([
            'success' => true,
            'photo' => [
                'id' => $photo->getId(),
                'filename' => $photo->getFilename(),
                'path' => $photo->getPath(),
                'originalName' => $photo->getOriginalName(),
            ]
        ]);
    }

    #[Route('/{id}/photos/{photoId}/delete', name: 'admin_sites_photo_delete', methods: ['POST'])]
    #[IsGranted(Permission::SITE_EDIT)]
    public function deletePhoto(
        Site $site,
        int $photoId,
        Request $request,
        EntityManagerInterface $em,
        SitePhotoRepository $photoRepository
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('delete_site_photo_' . $photoId, $request->request->get('_token'))) {
            return new JsonResponse(['error' => 'Token CSRF invalide'], 403);
        }

        $photo = $photoRepository->find($photoId);
        if (!$photo || $photo->getSite()->getId() !== $site->getId()) {
            return new JsonResponse(['error' => 'Photo non trouvée'], 404);
        }

        // Delete file
        $filePath = $this->getParameter('kernel.project_dir') . '/public/' . $photo->getPath();
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $em->remove($photo);
        $em->flush();

        return new JsonResponse(['success' => true]);
    }
}
