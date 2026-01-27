<?php

namespace App\Controller\Admin;

use App\Entity\Client;
use App\Entity\ClientPhoto;
use App\Form\ClientType;
use App\Repository\ClientRepository;
use App\Repository\ClientPhotoRepository;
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

#[Route('/admin/clients')]
#[IsGranted(Permission::CLIENT_VIEW)]
class ClientAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('', name: 'admin_clients_index', methods: ['GET'])]
    public function index(Request $request, ClientRepository $repository): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $type = $request->query->get('type');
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
            $type ?: null,
            $activeFilter,
            $page,
            20
        );

        $counts = $repository->countByType();

        return $this->render('admin/client/index.html.twig', [
            'clients' => $data['items'],
            'page' => $data['page'],
            'pages' => $data['pages'],
            'total' => $data['total'],
            'q' => $query,
            'type' => $type,
            'active' => $active,
            'counts' => $counts,
        ]);
    }

    #[Route('/new', name: 'admin_clients_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $client = new Client();
        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($client);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_clients_index');
        }

        return $this->render('admin/client/form.html.twig', [
            'form' => $form->createView(),
            'client' => $client,
            'isNew' => true,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_clients_edit', methods: ['GET', 'POST'])]
    public function edit(Client $client, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ClientType::class, $client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_clients_index');
        }

        return $this->render('admin/client/form.html.twig', [
            'form' => $form->createView(),
            'client' => $client,
            'isNew' => false,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_clients_delete', methods: ['POST'])]
    #[IsGranted(Permission::CLIENT_DELETE)]
    public function delete(Client $client, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete_client_' . $client->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('admin_clients_index');
        }

        // Vérifier si le client a des sites
        if ($client->getSites()->count() > 0) {
            $this->addFlash('error', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('admin_clients_index');
        }

        $em->remove($client);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_clients_index');
    }

    #[Route('/{id}/toggle', name: 'admin_clients_toggle', methods: ['POST'])]
    public function toggle(Client $client, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('toggle_client_' . $client->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', $this->translator->trans('flash.error'));
            return $this->redirectToRoute('admin_clients_index');
        }

        $client->setIsActive(!$client->isActive());
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.updated'));
        return $this->redirectToRoute('admin_clients_index');
    }

    #[Route('/search', name: 'admin_clients_search', methods: ['GET'])]
    public function search(Request $request, ClientRepository $repository): JsonResponse
    {
        $query = trim((string) $request->query->get('q', ''));

        if (strlen($query) < 2) {
            return new JsonResponse([]);
        }

        $clients = $repository->findForAutocomplete($query, 10);

        $results = array_map(fn(Client $c) => [
            'id' => $c->getId(),
            'name' => $c->getName(),
            'type' => $c->getTypeLabel(),
            'contactName' => $c->getContactName(),
        ], $clients);

        return new JsonResponse($results);
    }

    #[Route('/{id}', name: 'admin_clients_show', methods: ['GET'])]
    public function show(Client $client): Response
    {
        return $this->render('admin/client/show.html.twig', [
            'client' => $client,
        ]);
    }

    #[Route('/{id}/photos/upload', name: 'admin_clients_photos_upload', methods: ['POST'])]
    public function uploadPhotos(
        Client $client,
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        ClientPhotoRepository $photoRepo
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('upload_photos_' . $client->getId(), $request->request->get('_token'))) {
            return new JsonResponse(['error' => 'Token CSRF invalide.'], 400);
        }

        $uploadedFiles = $request->files->get('photos');
        if (!$uploadedFiles) {
            return new JsonResponse(['error' => 'Aucun fichier envoyé.'], 400);
        }

        // Ensure it's an array
        if (!is_array($uploadedFiles)) {
            $uploadedFiles = [$uploadedFiles];
        }

        // Check max photos limit
        $currentCount = $client->getPhotosCount();
        $maxPhotos = 20;
        $remainingSlots = $maxPhotos - $currentCount;

        if ($remainingSlots <= 0) {
            return new JsonResponse(['error' => 'Limite de 20 photos atteinte.'], 400);
        }

        $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/clients';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uploadedPhotos = [];
        $errors = [];

        foreach (array_slice($uploadedFiles, 0, $remainingSlots) as $file) {
            if (!$file || !$file->isValid()) {
                $errors[] = 'Fichier invalide.';
                continue;
            }

            // Check file type
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($file->getMimeType(), $allowedMimes)) {
                $errors[] = "Type de fichier non autorisé: {$file->getClientOriginalName()}";
                continue;
            }

            // Check file size (5MB max)
            if ($file->getSize() > 5 * 1024 * 1024) {
                $errors[] = "Fichier trop volumineux: {$file->getClientOriginalName()}";
                continue;
            }

            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

            try {
                $file->move($uploadDir, $newFilename);

                $photo = new ClientPhoto();
                $photo->setClient($client);
                $photo->setFilename($newFilename);
                $photo->setOriginalName($file->getClientOriginalName());
                $photo->setPosition($photoRepo->getNextPosition($client));

                $em->persist($photo);
                $client->addPhoto($photo);

                $uploadedPhotos[] = [
                    'id' => null, // Will be set after flush
                    'filename' => $newFilename,
                    'path' => '/uploads/clients/' . $newFilename,
                    'originalName' => $file->getClientOriginalName(),
                ];
            } catch (FileException $e) {
                $errors[] = "Erreur lors de l'upload: {$file->getClientOriginalName()}";
            }
        }

        $em->flush();

        // Update IDs after flush
        $photos = $client->getPhotos()->toArray();
        foreach ($uploadedPhotos as $i => &$uploaded) {
            foreach ($photos as $photo) {
                if ($photo->getFilename() === $uploaded['filename']) {
                    $uploaded['id'] = $photo->getId();
                    break;
                }
            }
        }

        return new JsonResponse([
            'success' => true,
            'photos' => $uploadedPhotos,
            'errors' => $errors,
            'totalPhotos' => $client->getPhotosCount(),
        ]);
    }

    #[Route('/{id}/photos/{photoId}/delete', name: 'admin_clients_photos_delete', methods: ['POST'])]
    public function deletePhoto(
        Client $client,
        int $photoId,
        Request $request,
        EntityManagerInterface $em,
        ClientPhotoRepository $photoRepo
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('delete_photo_' . $photoId, $request->request->get('_token'))) {
            return new JsonResponse(['error' => 'Token CSRF invalide.'], 400);
        }

        $photo = $photoRepo->find($photoId);
        if (!$photo || $photo->getClient() !== $client) {
            return new JsonResponse(['error' => 'Photo non trouvée.'], 404);
        }

        // Delete file from disk
        $filePath = $this->getParameter('kernel.project_dir') . '/public/uploads/clients/' . $photo->getFilename();
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        $client->removePhoto($photo);
        $em->remove($photo);
        $em->flush();

        return new JsonResponse([
            'success' => true,
            'totalPhotos' => $client->getPhotosCount(),
        ]);
    }

    #[Route('/{id}/photos/{photoId}/caption', name: 'admin_clients_photos_caption', methods: ['POST'])]
    public function updateCaption(
        Client $client,
        int $photoId,
        Request $request,
        EntityManagerInterface $em,
        ClientPhotoRepository $photoRepo
    ): JsonResponse {
        $photo = $photoRepo->find($photoId);
        if (!$photo || $photo->getClient() !== $client) {
            return new JsonResponse(['error' => 'Photo non trouvée.'], 404);
        }

        $data = json_decode($request->getContent(), true);
        $caption = trim($data['caption'] ?? '');

        $photo->setCaption($caption ?: null);
        $em->flush();

        return new JsonResponse(['success' => true]);
    }
}
