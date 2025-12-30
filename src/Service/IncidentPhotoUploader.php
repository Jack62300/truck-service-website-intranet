<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class IncidentPhotoUploader
{
    public function __construct(
        private readonly string $targetDir
    ) {}

    public function upload(UploadedFile $file): string
    {
        $fs = new Filesystem();
        $fs->mkdir($this->targetDir);

        $safeBase = bin2hex(random_bytes(16));
        $ext = $file->guessExtension() ?: 'bin';
        $filename = $safeBase.'.'.$ext;

        $file->move($this->targetDir, $filename);

        return $filename;
    }
}
