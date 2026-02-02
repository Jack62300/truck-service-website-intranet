<?php

namespace App\Controller;

use App\Repository\SharedFileRepository;
use App\Service\SharedFileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class PublicSharedFileController extends AbstractController
{
    #[Route('/dl/{token}', name: 'public_shared_file_download', methods: ['GET', 'POST'])]
    public function download(
        string $token,
        Request $request,
        SharedFileRepository $repo,
        SharedFileUploader $uploader,
        EntityManagerInterface $em,
    ): Response {
        $sharedFile = $repo->findByToken($token);

        if (!$sharedFile) {
            throw $this->createNotFoundException('Fichier introuvable.');
        }

        if ($sharedFile->isExpired()) {
            return $this->render('shared_files/download.html.twig', [
                'sharedFile' => $sharedFile,
                'error' => null,
                'expired' => true,
            ]);
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $password = $request->request->get('password', '');

            if (password_verify($password, $sharedFile->getPasswordHash())) {
                $filePath = $uploader->getFilePath($sharedFile->getFilename());

                if (!file_exists($filePath)) {
                    throw $this->createNotFoundException('Le fichier n\'existe plus sur le serveur.');
                }

                $sharedFile->incrementDownloadCount();
                $em->flush();

                $response = new BinaryFileResponse($filePath);
                $downloadName = $sharedFile->getDisplayName() . '.' . $sharedFile->getExtension();
                $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $downloadName);

                return $response;
            }

            $error = 'Mot de passe incorrect.';
        }

        return $this->render('shared_files/download.html.twig', [
            'sharedFile' => $sharedFile,
            'error' => $error,
            'expired' => false,
        ]);
    }
}
