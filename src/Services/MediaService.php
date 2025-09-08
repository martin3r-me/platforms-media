<?php

namespace Platform\Media\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Database\Eloquent\Collection;
use Platform\Media\Contracts\MediaServiceInterface;
use Platform\Media\Contracts\MediaUploadInterface;
use Platform\Media\Contracts\MediaVariantInterface;
use Platform\Media\Models\MediaFile;
use Platform\Media\Models\MediaMimeType;

class MediaService implements MediaServiceInterface
{
    protected MediaUploadInterface $uploadService;
    protected MediaVariantInterface $variantService;

    public function __construct(MediaUploadInterface $uploadService, MediaVariantInterface $variantService)
    {
        $this->uploadService = $uploadService;
        $this->variantService = $variantService;
    }

    public function storeToPool(UploadedFile $file, array $meta = []): MediaFile
    {
        return $this->uploadService->uploadToPool($file, $meta);
    }

    public function duplicateFromPool(MediaFile $poolFile, string $context, array $meta = []): MediaFile
    {
        return $this->uploadService->duplicateFromPool($poolFile, $context, $meta);
    }

    public function uploadToContext(UploadedFile $file, string $context, array $meta = []): MediaFile
    {
        return $this->uploadService->uploadToContext($file, $context, $meta);
    }

    public function deleteFile(MediaFile $file): bool
    {
        return $this->uploadService->deleteFile($file);
    }

    public function getPoolFiles(int $limit = null): Collection
    {
        $query = MediaFile::with('mimeType')->poolFiles()->orderBy('created_at', 'desc');
        
        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getFilesByType(string $type, int $limit = null): Collection
    {
        $query = MediaFile::with('mimeType')->orderBy('created_at', 'desc');

        switch ($type) {
            case 'images':
                $query->images();
                break;
            case 'videos':
                $query->videos();
                break;
            case 'documents':
                $query->documents();
                break;
            case 'audio':
                $query->audio();
                break;
            default:
                throw new \InvalidArgumentException("Unbekannter Dateityp: {$type}");
        }

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getStatistics(): array
    {
        return [
            'total_files' => MediaFile::count(),
            'total_images' => MediaFile::images()->count(),
            'total_videos' => MediaFile::videos()->count(),
            'total_documents' => MediaFile::documents()->count(),
            'total_audio' => MediaFile::audio()->count(),
            'pool_files' => MediaFile::poolFiles()->count(),
            'context_files' => MediaFile::contextFiles()->count(),
        ];
    }

    public function getFileUrl(MediaFile $file): string
    {
        return $file->url;
    }

    public function validateFile(UploadedFile $file): array
    {
        return $this->uploadService->validateFile($file);
    }

    public function detectMimeType(UploadedFile $file): MediaMimeType
    {
        return $this->uploadService->detectMimeType($file);
    }

    /**
     * Datei an ein Model anhängen (polymorphische Beziehung)
     */
    public function attachToModel(MediaFile $mediaFile, $model, string $role = 'default', array $meta = []): \Platform\Media\Models\MediaAttachment
    {
        return $model->media()->create([
            'media_file_id' => $mediaFile->id,
            'role' => $role,
            'meta' => $meta,
        ]);
    }

    /**
     * Datei von einem Model entfernen
     */
    public function detachFromModel(MediaFile $mediaFile, $model, string $role = null): bool
    {
        $query = $model->media()->where('media_file_id', $mediaFile->id);
        
        if ($role) {
            $query->where('role', $role);
        }

        return $query->delete() > 0;
    }

    /**
     * Alle Dateien eines Models abrufen
     */
    public function getModelMedia($model, string $role = null): Collection
    {
        $query = $model->media()->with('file.mimeType');
        
        if ($role) {
            $query->where('role', $role);
        }

        return $query->get()->pluck('file');
    }

    /**
     * Bildvarianten für eine Datei abrufen
     */
    public function getImageVariants(MediaFile $mediaFile): Collection
    {
        if (!$mediaFile->isImage()) {
            return collect();
        }

        return $mediaFile->imageVariants;
    }

    /**
     * Spezifische Bildvariante abrufen
     */
    public function getImageVariant(MediaFile $mediaFile, string $variantName): ?\Platform\Media\Models\MediaImageVariant
    {
        if (!$mediaFile->isImage()) {
            return null;
        }

        return $mediaFile->imageVariants()->where('variant_name', $variantName)->first();
    }

    /**
     * Datei-Suche
     */
    public function searchFiles(string $query, array $filters = []): Collection
    {
        $searchQuery = MediaFile::with('mimeType')
            ->where(function ($q) use ($query) {
                $q->where('original_name', 'like', "%{$query}%")
                  ->orWhereHas('mimeType', function ($mq) use ($query) {
                      $mq->where('description', 'like', "%{$query}%");
                  });
            });

        // Filter anwenden
        if (isset($filters['type'])) {
            switch ($filters['type']) {
                case 'images':
                    $searchQuery->images();
                    break;
                case 'videos':
                    $searchQuery->videos();
                    break;
                case 'documents':
                    $searchQuery->documents();
                    break;
                case 'audio':
                    $searchQuery->audio();
                    break;
            }
        }

        if (isset($filters['pool_only']) && $filters['pool_only']) {
            $searchQuery->poolFiles();
        }

        if (isset($filters['context_only']) && $filters['context_only']) {
            $searchQuery->contextFiles();
        }

        return $searchQuery->orderBy('created_at', 'desc')->get();
    }

    /**
     * Datei-Duplikate finden
     */
    public function findDuplicates(MediaFile $mediaFile): Collection
    {
        return MediaFile::where('hash', $mediaFile->hash)
            ->where('id', '!=', $mediaFile->id)
            ->with('mimeType')
            ->get();
    }

    /**
     * Speicherplatz-Statistiken
     */
    public function getStorageStatistics(): array
    {
        $totalSize = MediaFile::sum('file_size');
        $imageSize = MediaFile::images()->sum('file_size');
        $videoSize = MediaFile::videos()->sum('file_size');
        $documentSize = MediaFile::documents()->sum('file_size');
        $audioSize = MediaFile::audio()->sum('file_size');

        return [
            'total_size' => $totalSize,
            'total_size_formatted' => $this->formatBytes($totalSize),
            'image_size' => $imageSize,
            'image_size_formatted' => $this->formatBytes($imageSize),
            'video_size' => $videoSize,
            'video_size_formatted' => $this->formatBytes($videoSize),
            'document_size' => $documentSize,
            'document_size_formatted' => $this->formatBytes($documentSize),
            'audio_size' => $audioSize,
            'audio_size_formatted' => $this->formatBytes($audioSize),
        ];
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }
}
