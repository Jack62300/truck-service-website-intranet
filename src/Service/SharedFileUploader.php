<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class SharedFileUploader
{
    public function __construct(
        private readonly string $sharedFilesDir
    ) {}

    public function upload(UploadedFile $file): string
    {
        $fs = new Filesystem();
        $fs->mkdir($this->sharedFilesDir);

        $safeBase = bin2hex(random_bytes(16));
        $ext = $file->guessExtension() ?: 'bin';
        $filename = $safeBase . '.' . $ext;

        $file->move($this->sharedFilesDir, $filename);

        return $filename;
    }

    public function remove(string $filename): void
    {
        $path = $this->getFilePath($filename);
        $fs = new Filesystem();
        if ($fs->exists($path)) {
            $fs->remove($path);
        }
    }

    public function getFilePath(string $filename): string
    {
        return $this->sharedFilesDir . '/' . $filename;
    }
}
