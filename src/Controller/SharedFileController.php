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
    ): Response {
        $sharedFile = new SharedFile();
        $form = $this->createForm(SharedFileType::class, $sharedFile);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile $uploadedFile */
            $uploadedFile = $form->get('file')->getData();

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
    ): Response {
        if ($sharedFile->getUploadedBy() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('delete-shared-file-' . $sharedFile->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $uploader->remove($sharedFile->getFilename());
        $em->remove($sharedFile);
        $em->flush();

        $this->addFlash('success', 'Fichier supprimé.');

        return $this->redirectToRoute('shared_file_index');
    }
}
