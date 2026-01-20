<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Service sécurisé pour l'upload de fichiers
 * - Whitelist des extensions autorisées
 * - Validation MIME type
 * - Génération de noms de fichiers sécurisés
 */
class SecureFileUploadService
{
    // Extensions autorisées par type
    private const ALLOWED_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const ALLOWED_DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    // MIME types autorisés
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    private const ALLOWED_DOCUMENT_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    // Taille maximale par défaut (5 Mo)
    private const DEFAULT_MAX_SIZE = 5 * 1024 * 1024;

    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly string $projectDir,
    ) {
    }

    /**
     * Upload une image de manière sécurisée
     *
     * @param UploadedFile $file Le fichier uploadé
     * @param string $targetDirectory Sous-dossier dans public/uploads/
     * @param int|null $maxSize Taille max en bytes (défaut: 5 Mo)
     * @return string Le nom du fichier généré
     * @throws FileException Si le fichier n'est pas valide
     */
    public function uploadImage(UploadedFile $file, string $targetDirectory, ?int $maxSize = null): string
    {
        return $this->upload($file, $targetDirectory, self::ALLOWED_IMAGE_EXTENSIONS, self::ALLOWED_IMAGE_MIMES, $maxSize);
    }

    /**
     * Upload un document de manière sécurisée
     */
    public function uploadDocument(UploadedFile $file, string $targetDirectory, ?int $maxSize = null): string
    {
        return $this->upload($file, $targetDirectory, self::ALLOWED_DOCUMENT_EXTENSIONS, self::ALLOWED_DOCUMENT_MIMES, $maxSize);
    }

    /**
     * Méthode générique d'upload sécurisé
     */
    private function upload(
        UploadedFile $file,
        string $targetDirectory,
        array $allowedExtensions,
        array $allowedMimes,
        ?int $maxSize = null
    ): string {
        $maxSize = $maxSize ?? self::DEFAULT_MAX_SIZE;

        // 1. Vérifier la taille
        if ($file->getSize() > $maxSize) {
            throw new FileException(sprintf(
                'Le fichier est trop volumineux. Taille max: %d Mo',
                $maxSize / 1024 / 1024
            ));
        }

        // 2. Vérifier le MIME type réel (pas celui déclaré par le client)
        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, $allowedMimes, true)) {
            throw new FileException(sprintf(
                'Type de fichier non autorisé: %s. Types autorisés: %s',
                $mimeType,
                implode(', ', $allowedMimes)
            ));
        }

        // 3. Vérifier l'extension (double vérification)
        $extension = strtolower($file->guessExtension() ?? '');
        if (!in_array($extension, $allowedExtensions, true)) {
            // Fallback sur l'extension du nom original
            $originalExtension = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
            if (!in_array($originalExtension, $allowedExtensions, true)) {
                throw new FileException(sprintf(
                    'Extension de fichier non autorisée. Extensions autorisées: %s',
                    implode(', ', $allowedExtensions)
                ));
            }
            $extension = $originalExtension;
        }

        // 4. Générer un nom de fichier sécurisé
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $newFilename = sprintf('%s-%s.%s', $safeFilename, uniqid(), $extension);

        // 5. Créer le répertoire si nécessaire
        $uploadDir = $this->projectDir . '/public/uploads/' . $targetDirectory;
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new FileException('Impossible de créer le répertoire d\'upload');
            }
        }

        // 6. Déplacer le fichier
        try {
            $file->move($uploadDir, $newFilename);
        } catch (FileException $e) {
            throw new FileException('Erreur lors de l\'upload du fichier: ' . $e->getMessage());
        }

        return $newFilename;
    }

    /**
     * Supprime un fichier uploadé
     */
    public function deleteFile(string $filename, string $targetDirectory): bool
    {
        $filePath = $this->projectDir . '/public/uploads/' . $targetDirectory . '/' . $filename;

        if (file_exists($filePath)) {
            return unlink($filePath);
        }

        return false;
    }

    /**
     * Retourne le chemin complet d'un fichier uploadé
     */
    public function getFilePath(string $filename, string $targetDirectory): string
    {
        return $this->projectDir . '/public/uploads/' . $targetDirectory . '/' . $filename;
    }

    /**
     * Retourne l'URL publique d'un fichier uploadé
     */
    public function getPublicPath(string $filename, string $targetDirectory): string
    {
        return '/uploads/' . $targetDirectory . '/' . $filename;
    }
}
