<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class DriverBanPhotoUploader
{
    public function __construct(
        private readonly string $targetDir
    ) {
    }

    /**
     * Upload a photo file and return the generated filename
     *
     * @param UploadedFile $file
     * @return string The filename (not the full path)
     * @throws FileException
     */
    public function upload(UploadedFile $file): string
    {
        // Ensure the target directory exists
        $fs = new Filesystem();
        $fs->mkdir($this->targetDir);

        // Generate a secure random filename
        $safeBase = bin2hex(random_bytes(16));
        $ext = $file->guessExtension() ?: 'bin';
        $filename = $safeBase . '.' . $ext;

        // Move the file
        try {
            $file->move($this->targetDir, $filename);
        } catch (\Exception $e) {
            throw new FileException('Failed to upload driver ban photo: ' . $e->getMessage());
        }

        return $filename;
    }

    /**
     * Delete a photo file
     *
     * @param string $filename
     * @return void
     */
    public function delete(string $filename): void
    {
        $filepath = $this->targetDir . '/' . $filename;

        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }

    /**
     * Get the full path for a filename
     *
     * @param string $filename
     * @return string
     */
    public function getFullPath(string $filename): string
    {
        return $this->targetDir . '/' . $filename;
    }

    /**
     * Get the target directory
     *
     * @return string
     */
    public function getTargetDir(): string
    {
        return $this->targetDir;
    }
}
