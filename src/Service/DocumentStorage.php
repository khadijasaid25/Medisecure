<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class DocumentStorage
{
    public function __construct(private string $documentsDirectory)
    {
    }

    public function store(UploadedFile $file): string
    {
        $newName = bin2hex(random_bytes(16)) . '.pdf';
        $file->move($this->documentsDirectory, $newName);

        return $newName;
    }

    public function path(string $storedName): string
    {
        return $this->documentsDirectory . '/' . basename($storedName);
    }

    public function remove(string $storedName): void
    {
        $path = $this->path($storedName);

        if (is_file($path)) {
            unlink($path);
        }
    }
}