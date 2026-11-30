<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class PhotoUploader
{
    public function __construct(private string $doctorsDirectory)
    {
    }

    /**
     * Enregistre la photo avec un nom aléatoire et renvoie ce nom.
     * L'extension vient du VRAI type du fichier, pas du nom envoyé par l'utilisateur.
     */
    public function upload(UploadedFile $file): string
    {
        $extension = $file->guessExtension() ?: 'jpg';
        $newName = bin2hex(random_bytes(16)) . '.' . $extension;

        $file->move($this->doctorsDirectory, $newName);

        return $newName;
    }

    /**
     * Supprime une ancienne photo (basename empêche de sortir du dossier).
     */
    public function remove(?string $fileName): void
    {
        if (!$fileName) {
            return;
        }

        $path = $this->doctorsDirectory . '/' . basename($fileName);

        if (is_file($path)) {
            unlink($path);
        }
    }
}