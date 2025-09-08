<?php

namespace Platform\Media\Contracts;

use Illuminate\Http\UploadedFile;
use Platform\Media\Models\MediaFile;

interface MediaUploadInterface
{
    /**
     * Datei in den Media Pool hochladen
     */
    public function uploadToPool(UploadedFile $file, array $meta = []): MediaFile;

    /**
     * Datei in einen spezifischen Kontext hochladen
     */
    public function uploadToContext(UploadedFile $file, string $context, array $meta = []): MediaFile;

    /**
     * Datei direkt an ein Model anhängen
     */
    public function uploadToModel(UploadedFile $file, $model, array $meta = []): MediaFile;

    /**
     * Datei aus dem Pool in einen Kontext duplizieren
     */
    public function duplicateFromPool(MediaFile $poolFile, string $context, array $meta = []): MediaFile;

    /**
     * Datei aus dem Pool an ein Model anhängen
     */
    public function duplicateFromPoolToModel(MediaFile $poolFile, $model, array $meta = []): MediaFile;

    /**
     * Datei löschen (Pool oder Kontext)
     */
    public function deleteFile(MediaFile $file): bool;

    /**
     * Datei-Validierung
     */
    public function validateFile(UploadedFile $file): array;

    /**
     * MIME-Type automatisch erkennen und zuordnen
     */
    public function detectMimeType(UploadedFile $file): \Platform\Media\Models\MediaMimeType;
}
