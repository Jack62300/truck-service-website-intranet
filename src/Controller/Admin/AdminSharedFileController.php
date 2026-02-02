<?php

namespace App\Controller\Admin;

use App\Entity\SharedFile;
use App\Repository\SharedFileRepository;
use App\Security\Permission;
use App\Service\SharedFileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/shared-files')]
#[IsGranted(Permission::ADMIN_DASHBOARD)]
class AdminSharedFileController extends AbstractController
{
    #[Route('', name: 'admin_shared_file_index', methods: ['GET'])]
    public function index(SharedFileRepository $repo): Response
    {
        $files = $repo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/shared_files/index.html.twig', [
            'files' => $files,
        ]);
    }

    #[Route('/{id}/preview', name: 'admin_shared_file_preview', methods: ['GET'])]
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

    #[Route('/{id}/delete', name: 'admin_shared_file_delete', methods: ['POST'])]
    public function delete(
        SharedFile $sharedFile,
        Request $request,
        EntityManagerInterface $em,
        SharedFileUploader $uploader,
    ): Response {
        if (!$this->isCsrfTokenValid('admin-delete-shared-file-' . $sharedFile->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $uploader->remove($sharedFile->getFilename());
        $em->remove($sharedFile);
        $em->flush();

        $this->addFlash('success', 'Fichier supprimé.');

        return $this->redirectToRoute('admin_shared_file_index');
    }
}
