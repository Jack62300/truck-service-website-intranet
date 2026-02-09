<?php

namespace App\Controller;

use App\Entity\SharedFile;
use App\Form\SharedFileType;
use App\Repository\SharedFileRepository;
use App\Security\Permission;
use App\Service\SharedFileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/shared-files')]
class SharedFileController extends AbstractController
{
    #[Route('', name: 'shared_file_index', methods: ['GET'])]
    #[IsGranted(Permission::SHARED_FILE_VIEW)]
    public function index(SharedFileRepository $repo): Response
    {
        $files = $repo->findBy(
            ['uploadedBy' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('shared_files/index.html.twig', [
            'files' => $files,
        ]);
    }

    #[Route('/new', name: 'shared_file_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::SHARED_FILE_CREATE)]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SharedFileUploader $uploader,
        LoggerInterface $logger,
    ): Response {
        // Detect if the upload was truncated by PHP (post_max_size exceeded)
        if ($request->isMethod('POST')) {
            $contentLength = $request->server->get('CONTENT_LENGTH');
            $postMaxSize = $this->getPostMaxSizeBytes();

            if ($contentLength && $postMaxSize > 0 && (int) $contentLength > $postMaxSize) {
                $this->addFlash('danger', 'Le fichier est trop volumineux. Taille maximum autorisée par le serveur : ' . $this->formatFileSize($postMaxSize) . '.');

                return $this->redirectToRoute('shared_file_new');
            }
        }

        $sharedFile = new SharedFile();
        $form = $this->createForm(SharedFileType::class, $sharedFile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $uploadedFile */
            $uploadedFile = $form->get('file')->getData();

            if (!$uploadedFile) {
                $this->addFlash('danger', 'Aucun fichier reçu par le serveur. Le fichier est peut-être trop volumineux.');

                return $this->redirectToRoute('shared_file_new');
            }

            if (!$uploadedFile->isValid()) {
                $this->addFlash('danger', match ($uploadedFile->getError()) {
                    \UPLOAD_ERR_INI_SIZE, \UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille maximum autorisée (' . $this->formatFileSize($this->getPostMaxSizeBytes()) . ').',
                    \UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement envoyé. Veuillez réessayer.',
                    \UPLOAD_ERR_NO_FILE => 'Aucun fichier n\'a été envoyé.',
                    \UPLOAD_ERR_NO_TMP_DIR => 'Erreur serveur : répertoire temporaire manquant.',
                    \UPLOAD_ERR_CANT_WRITE => 'Erreur serveur : impossible d\'écrire le fichier.',
                    \UPLOAD_ERR_EXTENSION => 'L\'envoi du fichier a été bloqué par le serveur.',
                    default => 'Erreur lors de l\'envoi du fichier (code ' . $uploadedFile->getError() . ').',
                });

                return $this->redirectToRoute('shared_file_new');
            }

            try {
                // Capture file info BEFORE upload() moves the temp file
                $originalName = $uploadedFile->getClientOriginalName();
                $extension = $uploadedFile->getClientOriginalExtension();
                $fileSize = $uploadedFile->getSize();
                $mimeType = $uploadedFile->getClientMimeType() ?? 'application/octet-stream';

                $filename = $uploader->upload($uploadedFile);

                $sharedFile->setFilename($filename);
                $sharedFile->setOriginalName($originalName);
                $sharedFile->setExtension($extension);
                $sharedFile->setFileSize($fileSize);
                $sharedFile->setMimeType($mimeType);
                $sharedFile->setUploadedBy($this->getUser());

                // Generate plain password, store it, and hash it
                $plainPassword = bin2hex(random_bytes(4)); // 8 chars hex
                $sharedFile->setPlainSharePassword($plainPassword);
                $sharedFile->setPasswordHash(password_hash($plainPassword, PASSWORD_BCRYPT));

                $em->persist($sharedFile);
                $em->flush();

                $shareUrl = $this->generateUrl('public_shared_file_download', [
                    'token' => $sharedFile->getShareToken(),
                ], UrlGeneratorInterface::ABSOLUTE_URL);

                return $this->render('shared_files/created.html.twig', [
                    'sharedFile' => $sharedFile,
                    'shareUrl' => $shareUrl,
                    'plainPassword' => $plainPassword,
                ]);
            } catch (\Exception $e) {
                $logger->error('Shared file upload failed: ' . $e->getMessage());
                $this->addFlash('danger', 'Erreur lors de l\'enregistrement du fichier. Veuillez réessayer.');

                return $this->redirectToRoute('shared_file_new');
            }
        }

        // Convert form validation errors to flash messages
        if ($form->isSubmitted() && !$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('danger', $error->getMessage());
            }

            return $this->redirectToRoute('shared_file_new');
        }

        return $this->render('shared_files/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/preview', name: 'shared_file_preview', methods: ['GET'])]
    #[IsGranted(Permission::SHARED_FILE_VIEW)]
    public function preview(SharedFile $sharedFile, SharedFileUploader $uploader): Response
    {
        $filePath = $uploader->getFilePath($sharedFile->getFilename());

        if (!file_exists($filePath)) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($filePath);
        $response->headers->set('Content-Type', $sharedFile->getMimeType());

        return $response;
    }

    #[Route('/{id}/delete', name: 'shared_file_delete', methods: ['POST'])]
    #[IsGranted(Permission::SHARED_FILE_VIEW)]
    public function delete(
        SharedFile $sharedFile,
        Request $request,
        EntityManagerInterface $em,
        SharedFileUploader $uploader,
        LoggerInterface $logger,
    ): Response {
        if ($sharedFile->getUploadedBy() !== $this->getUser()) {
            $this->addFlash('danger', 'Vous n\'êtes pas autorisé à supprimer ce fichier.');

            return $this->redirectToRoute('shared_file_index');
        }

        if (!$this->isCsrfTokenValid('delete-shared-file-' . $sharedFile->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Token de sécurité invalide. Veuillez réessayer.');

            return $this->redirectToRoute('shared_file_index');
        }

        try {
            $uploader->remove($sharedFile->getFilename());
            $em->remove($sharedFile);
            $em->flush();

            $this->addFlash('success', 'Fichier supprimé.');
        } catch (\Exception $e) {
            $logger->error('Shared file deletion failed: ' . $e->getMessage());
            $this->addFlash('danger', 'Erreur lors de la suppression du fichier.');
        }

        return $this->redirectToRoute('shared_file_index');
    }

    private function getPostMaxSizeBytes(): int
    {
        $val = ini_get('post_max_size');
        if (!$val) {
            return 0;
        }

        $val = trim($val);
        $unit = strtolower($val[\strlen($val) - 1]);
        $num = (int) $val;

        return match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => $num,
        };
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024 * 1024) {
            return round($bytes / (1024 * 1024 * 1024), 1) . ' Go';
        }
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 1) . ' Mo';
        }

        return round($bytes / 1024, 1) . ' Ko';
    }
}
