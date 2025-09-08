<?php

namespace Platform\Media\Contracts;

use Illuminate\Http\UploadedFile;
use Platform\Media\Models\MediaFile;
use Illuminate\Database\Eloquent\Collection;

interface MediaServiceInterface
{
    /**
     * Datei in den Pool hochladen
     */
    public function storeToPool(UploadedFile $file, array $meta = []): MediaFile;

    /**
     * Datei aus Pool in Kontext duplizieren
     */
    public function duplicateFromPool(MediaFile $poolFile, string $context, array $meta = []): MediaFile;

    /**
     * Datei direkt in Kontext hochladen
     */
    public function uploadToContext(UploadedFile $file, string $context, array $meta = []): MediaFile;

    /**
     * Datei löschen
     */
    public function deleteFile(MediaFile $file): bool;

    /**
     * Pool-Dateien abrufen
     */
    public function getPoolFiles(int $limit = null): Collection;

    /**
     * Dateien nach Typ filtern
     */
    public function getFilesByType(string $type, int $limit = null): Collection;

    /**
     * Datei-Statistiken abrufen
     */
    public function getStatistics(): array;

    /**
     * Datei-URL generieren
     */
    public function getFileUrl(MediaFile $file): string;

    /**
     * Datei-Validierung
     */
    public function validateFile(UploadedFile $file): array;

    /**
     * MIME-Type erkennen
     */
    public function detectMimeType(UploadedFile $file): \Platform\Media\Models\MediaMimeType;
}
