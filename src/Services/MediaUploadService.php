<?php

namespace Platform\Media\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Platform\Media\Contracts\MediaUploadInterface;
use Platform\Media\Models\MediaFile;
use Platform\Media\Models\MediaMimeType;
use Platform\Media\Services\MediaVariantService;

class MediaUploadService implements MediaUploadInterface
{
    protected MediaVariantService $variantService;
    protected string $disk;
    protected array $prefixes;

    public function __construct(MediaVariantService $variantService)
    {
        $this->variantService = $variantService;
        $this->disk = config('media.storage.disk', 'wasabi');
        $this->prefixes = config('media.storage.prefixes', []);
    }

    public function uploadToPool(UploadedFile $file, array $meta = []): MediaFile
    {
        $this->writeLog('MediaUploadService: uploadToPool started', [
            'filename' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'meta' => $meta
        ]);

        // Validierung
        $validation = $this->validateFile($file);
        if (!$validation['valid']) {
            $this->writeLog('MediaUploadService: File validation failed', [
                'errors' => $validation['errors']
            ]);
            throw new \InvalidArgumentException($validation['errors'][0]);
        }

        $this->writeLog('MediaUploadService: File validation passed');

        // MIME-Type erkennen
        try {
            $mimeType = $this->detectMimeType($file);
            $this->writeLog('MediaUploadService: MIME-Type detected', [
                'mime_type_id' => $mimeType->id,
                'mime_type' => $mimeType->mime_type
            ]);
        } catch (\Exception $e) {
            $this->writeLog('MediaUploadService: MIME-Type detection failed', [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        // Hash generieren - FIX: Verwende getRealPath() für Livewire Files
        try {
            $realPath = $file->getRealPath();
            $this->writeLog('MediaUploadService: File real path', ['real_path' => $realPath]);
            
            if (!$realPath || !file_exists($realPath)) {
                $this->writeLog('MediaUploadService: File does not exist at real path', [
                    'real_path' => $realPath,
                    'file_exists' => file_exists($realPath)
                ]);
                throw new \Exception('Temporary file not found');
            }
            
            $hash = hash_file('sha256', $realPath);
            $this->writeLog('MediaUploadService: Hash generated', ['hash' => $hash]);
        } catch (\Exception $e) {
            $this->writeLog('MediaUploadService: Hash generation failed', [
                'error' => $e->getMessage(),
                'real_path' => $file->getRealPath()
            ]);
            throw $e;
        }

        // Prüfen ob Datei bereits existiert
        $existingFile = MediaFile::where('hash', $hash)->first();
        if ($existingFile) {
            $this->writeLog('MediaUploadService: File already exists, returning existing file', [
                'existing_file_id' => $existingFile->id
            ]);
            return $existingFile;
        }

        // Pfad generieren
        $path = $this->generatePoolPath($file, $mimeType);
        $this->writeLog('MediaUploadService: Pool path generated', ['path' => $path]);

        // Datei speichern
        try {
            $storedPath = Storage::disk($this->disk)->putFileAs(
                dirname($path),
                $file,
                basename($path)
            );
            $this->writeLog('MediaUploadService: File stored successfully', [
                'stored_path' => $storedPath,
                'disk' => $this->disk
            ]);
        } catch (\Exception $e) {
            $this->writeLog('MediaUploadService: File storage failed', [
                'error' => $e->getMessage(),
                'disk' => $this->disk,
                'path' => $path
            ]);
            throw $e;
        }

        // Meta-Daten extrahieren
        $fileMeta = $this->extractFileMeta($file, $mimeType);
        $this->writeLog('MediaUploadService: File meta extracted', ['meta' => $fileMeta]);

        // MediaFile erstellen
        try {
            $mediaFile = MediaFile::create([
                'disk' => $this->disk,
                'path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'hash' => $hash,
                'mime_type_id' => $mimeType->id,
                'file_size' => $file->getSize(),
                'meta' => array_merge($fileMeta, $meta),
                'is_pool_file' => true,
                'category' => 'pool',
                'team_id' => auth()->user()?->currentTeam?->id,
            ]);
            $this->writeLog('MediaUploadService: MediaFile created successfully', [
                'media_file_id' => $mediaFile->id,
                'path' => $mediaFile->path
            ]);
        } catch (\Exception $e) {
            $this->writeLog('MediaUploadService: MediaFile creation failed', [
                'error' => $e->getMessage(),
                'data' => [
                    'disk' => $this->disk,
                    'path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                    'hash' => $hash,
                    'mime_type_id' => $mimeType->id,
                    'file_size' => $file->getSize(),
                ]
            ]);
            throw $e;
        }

        // Bildvarianten generieren falls Bild (asynchron)
        if ($mediaFile->isImage()) {
            $this->writeLog('MediaUploadService: Dispatching image variant generation job', [
                'media_file_id' => $mediaFile->id
            ]);
            try {
                \Platform\Media\Jobs\GenerateImageVariantsJob::dispatch($mediaFile);
                $this->writeLog('MediaUploadService: Image variant generation job dispatched successfully');
            } catch (\Exception $e) {
                $this->writeLog('MediaUploadService: Failed to dispatch image variant generation job', [
                    'error' => $e->getMessage(),
                    'media_file_id' => $mediaFile->id
                ]);
                // Nicht werfen, da Haupt-Upload erfolgreich war
            }
        }

        $this->writeLog('MediaUploadService: uploadToPool completed successfully', [
            'media_file_id' => $mediaFile->id
        ]);

        return $mediaFile;
    }

    public function uploadToContext(UploadedFile $file, string $context, array $meta = []): MediaFile
    {
        // Validierung
        $validation = $this->validateFile($file);
        if (!$validation['valid']) {
            throw new \InvalidArgumentException($validation['errors'][0]);
        }

        // MIME-Type erkennen
        $mimeType = $this->detectMimeType($file);

        // Hash generieren
        $hash = hash_file('sha256', $file->getRealPath());

        // Pfad generieren
        $path = $this->generateContextPath($file, $context, $mimeType);

        // Datei speichern
        $storedPath = Storage::disk($this->disk)->putFileAs(
            dirname($path),
            $file,
            basename($path)
        );

        // Meta-Daten extrahieren
        $fileMeta = $this->extractFileMeta($file, $mimeType);

        // MediaFile erstellen
        $mediaFile = MediaFile::create([
            'disk' => $this->disk,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'hash' => $hash,
            'mime_type_id' => $mimeType->id,
            'file_size' => $file->getSize(),
            'meta' => array_merge($fileMeta, $meta),
            'is_pool_file' => false,
            'category' => $context,
        ]);

        // Bildvarianten generieren falls Bild (asynchron)
        if ($mediaFile->isImage()) {
            try {
                \Platform\Media\Jobs\GenerateImageVariantsJob::dispatch($mediaFile);
            } catch (\Exception $e) {
                // Nicht werfen, da Haupt-Upload erfolgreich war
            }
        }

        return $mediaFile;
    }

    public function uploadToModel(UploadedFile $file, $model, array $meta = []): MediaFile
    {
        // Validierung
        $validation = $this->validateFile($file);
        if (!$validation['valid']) {
            throw new \InvalidArgumentException($validation['errors'][0]);
        }

        // MIME-Type erkennen
        $mimeType = $this->detectMimeType($file);

        // Hash generieren
        $hash = hash_file('sha256', $file->getRealPath());

        // Pfad generieren (aus Model-Trait)
        $path = $this->generateContextPathFromModel($file, $model, $mimeType);

        // Datei speichern
        $storedPath = Storage::disk($this->disk)->putFileAs(
            dirname($path),
            $file,
            basename($path)
        );

        // Meta-Daten extrahieren
        $fileMeta = $this->extractFileMeta($file, $mimeType);

        // Context aus Model ableiten
        $context = $this->extractModelSegmentFromNamespace($model);

        // MediaFile erstellen
        $mediaFile = MediaFile::create([
            'disk' => $this->disk,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'hash' => $hash,
            'mime_type_id' => $mimeType->id,
            'file_size' => $file->getSize(),
            'meta' => array_merge($fileMeta, $meta),
            'is_pool_file' => false,
            'category' => $context,
        ]);

        // Bildvarianten generieren falls Bild
        if ($mediaFile->isImage()) {
            $this->variantService->generateVariants($mediaFile);
        }

        return $mediaFile;
    }

    public function duplicateFromPool(MediaFile $poolFile, string $context, array $meta = []): MediaFile
    {
        if (!$poolFile->is_pool_file) {
            throw new \InvalidArgumentException('Nur Pool-Dateien können dupliziert werden');
        }

        // Pfad für Kontext generieren
        $contextPath = $this->generateContextPathFromPool($poolFile, $context);

        // Datei kopieren
        $copied = Storage::disk($this->disk)->copy($poolFile->path, $contextPath);

        if (!$copied) {
            throw new \RuntimeException('Fehler beim Kopieren der Datei');
        }

        // MediaFile erstellen
        $duplicatedFile = MediaFile::create([
            'disk' => $this->disk,
            'path' => $contextPath,
            'original_name' => $poolFile->original_name,
            'hash' => $poolFile->hash, // Gleicher Hash
            'mime_type_id' => $poolFile->mime_type_id,
            'file_size' => $poolFile->file_size,
            'meta' => array_merge($poolFile->meta, $meta),
            'is_pool_file' => false,
            'category' => $context,
        ]);

        // Bildvarianten kopieren falls Bild
        if ($duplicatedFile->isImage()) {
            $this->variantService->duplicateVariants($poolFile, $duplicatedFile);
        }

        return $duplicatedFile;
    }

    public function duplicateFromPoolToModel(MediaFile $poolFile, $model, array $meta = []): MediaFile
    {
        if (!$poolFile->is_pool_file) {
            throw new \InvalidArgumentException('Nur Pool-Dateien können dupliziert werden');
        }

        // Pfad für Model generieren (aus Model-Trait)
        $modelPath = $this->generateContextPathFromModel(new \Illuminate\Http\UploadedFile(
            $poolFile->path,
            $poolFile->original_name
        ), $model, $poolFile->mimeType);

        // Datei kopieren
        $copied = Storage::disk($this->disk)->copy($poolFile->path, $modelPath);

        if (!$copied) {
            throw new \RuntimeException('Fehler beim Kopieren der Datei');
        }

        // Context aus Model ableiten
        $context = $this->extractModelSegmentFromNamespace($model);

        // MediaFile erstellen
        $duplicatedFile = MediaFile::create([
            'disk' => $this->disk,
            'path' => $modelPath,
            'original_name' => $poolFile->original_name,
            'hash' => $poolFile->hash, // Gleicher Hash
            'mime_type_id' => $poolFile->mime_type_id,
            'file_size' => $poolFile->file_size,
            'meta' => array_merge($poolFile->meta, $meta),
            'is_pool_file' => false,
            'category' => $context,
        ]);

        // Bildvarianten kopieren falls Bild
        if ($duplicatedFile->isImage()) {
            $this->variantService->duplicateVariants($poolFile, $duplicatedFile);
        }

        return $duplicatedFile;
    }

    public function deleteFile(MediaFile $file): bool
    {
        // Datei vom Storage löschen
        $deleted = Storage::disk($this->disk)->delete($file->path);

        if ($deleted) {
            // Bildvarianten löschen
            if ($file->isImage()) {
                $this->variantService->deleteAllVariants($file);
            }

            // MediaFile löschen
            $file->delete();
        }

        return $deleted;
    }

    public function validateFile(UploadedFile $file): array
    {
        $errors = [];

        // Größe prüfen
        $maxSize = config('media.upload.max_size', 50 * 1024 * 1024); // 50MB
        if ($file->getSize() > $maxSize) {
            $errors[] = 'Datei ist zu groß. Maximum: ' . $this->formatBytes($maxSize);
        }

        // MIME-Type prüfen
        $allowedMimes = config('media.upload.allowed_mimes', []);
        if (!empty($allowedMimes) && !in_array($file->getMimeType(), $allowedMimes)) {
            $errors[] = 'Dateityp nicht erlaubt: ' . $file->getMimeType();
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    public function detectMimeType(UploadedFile $file): MediaMimeType
    {
        $mimeType = $file->getMimeType();
        
        $this->writeLog('MediaUploadService: detectMimeType', [
            'detected_mime_type' => $mimeType,
            'filename' => $file->getClientOriginalName()
        ]);
        
        $mediaMimeType = MediaMimeType::where('mime_type', $mimeType)->first();
        
        if (!$mediaMimeType) {
            $this->writeLog('MediaUploadService: MIME-Type not found in database', [
                'mime_type' => $mimeType,
                'available_mime_types' => MediaMimeType::pluck('mime_type')->toArray()
            ]);
            throw new \Exception("MIME-Type '{$mimeType}' nicht in der Datenbank gefunden. Bitte Seeder ausführen.");
        }
        
        $this->writeLog('MediaUploadService: MIME-Type found in database', [
            'mime_type_id' => $mediaMimeType->id,
            'description' => $mediaMimeType->description
        ]);
        
        return $mediaMimeType;
    }

    protected function generatePoolPath(UploadedFile $file, MediaMimeType $mimeType): string
    {
        $prefix = $this->replaceEnvPlaceholders($this->prefixes['pool']);
        $extension = $mimeType->extension ?: $file->getClientOriginalExtension();
        $filename = Str::random(40) . '.' . $extension;
        
        // Team-spezifischer Pfad
        $team = auth()->user()?->currentTeam;
        $teamSegment = $team ? $this->sanitizeTeamName($team->name) : 'unknown';
        
        return $prefix . '/' . $teamSegment . '/' . date('Y/m') . '/' . $filename;
    }

    protected function generateContextPath(UploadedFile $file, string $context, MediaMimeType $mimeType): string
    {
        $prefix = $this->replaceEnvPlaceholders($this->prefixes['internal']);
        $extension = $mimeType->extension ?: $file->getClientOriginalExtension();
        $filename = Str::random(40) . '.' . $extension;
        
        // Team-spezifischer Pfad
        $team = auth()->user()?->currentTeam;
        $teamSegment = $team ? $this->sanitizeTeamName($team->name) : 'unknown';
        
        return $prefix . '/' . $teamSegment . '/' . $context . '/' . date('Y/m') . '/' . $filename;
    }

    protected function generateContextPathFromModel(UploadedFile $file, $model, MediaMimeType $mimeType): string
    {
        $prefix = $this->replaceEnvPlaceholders($this->prefixes['internal']);
        $extension = $mimeType->extension ?: $file->getClientOriginalExtension();
        $filename = Str::random(40) . '.' . $extension;
        
        // Pfad-Segmente aus Model-Trait generieren
        $segments = [];
        
        // Model-Segment (z.B. 'hcm', 'food-service')
        if (method_exists($model, 'mediaStorageModelSegment')) {
            $modelSegment = $model->mediaStorageModelSegment();
            if ($modelSegment) {
                $segments[] = $modelSegment;
            }
        } else {
            // Fallback: Aus Namespace ableiten
            $segments[] = $this->extractModelSegmentFromNamespace($model);
        }
        
        // ID-Segment
        if (method_exists($model, 'mediaStorageIdSegment')) {
            $idSegment = $model->mediaStorageIdSegment();
            if ($idSegment) {
                $segments[] = $idSegment;
            } else {
                $segments[] = $model->id;
            }
        } else {
            $segments[] = $model->id;
        }
        
        // Zusätzliche Segmente
        if (method_exists($model, 'mediaStorageExtraSegments')) {
            $extraSegments = $model->mediaStorageExtraSegments();
            if (is_array($extraSegments)) {
                $segments = array_merge($segments, $extraSegments);
            }
        }
        
        // Team-Segment (ganz vorne)
        $team = auth()->user()?->currentTeam;
        $teamSegment = $team ? $this->sanitizeTeamName($team->name) : 'unknown';
        
        // Datum-Segment
        $segments[] = date('Y/m');
        
        return $prefix . '/' . $teamSegment . '/' . implode('/', $segments) . '/' . $filename;
    }

    protected function generateContextPathFromPool(MediaFile $poolFile, string $context): string
    {
        $prefix = $this->replaceEnvPlaceholders($this->prefixes['internal']);
        $extension = pathinfo($poolFile->path, PATHINFO_EXTENSION);
        $filename = Str::random(40) . '.' . $extension;
        
        // Team-spezifischer Pfad
        $team = auth()->user()?->currentTeam;
        $teamSegment = $team ? $this->sanitizeTeamName($team->name) : 'unknown';
        
        return $prefix . '/' . $teamSegment . '/' . $context . '/' . date('Y/m') . '/' . $filename;
    }

    protected function extractFileMeta(UploadedFile $file, MediaMimeType $mimeType): array
    {
        $meta = [
            'uploaded_at' => now()->toISOString(),
            'original_extension' => $file->getClientOriginalExtension(),
        ];

        // Bild-Meta-Daten extrahieren
        if ($mimeType->is_image) {
            $imageInfo = getimagesize($file->getRealPath());
            if ($imageInfo) {
                $meta['width'] = $imageInfo[0];
                $meta['height'] = $imageInfo[1];
            }
        }

        return $meta;
    }

    protected function replaceEnvPlaceholders(string $path): string
    {
        return str_replace('{env}', config('app.env', 'local'), $path);
    }

    /**
     * Team-Name für Dateisystem-Pfade sanitieren
     */
    protected function sanitizeTeamName(string $teamName): string
    {
        // Nur alphanumerische Zeichen und Bindestriche erlauben
        $sanitized = preg_replace('/[^a-zA-Z0-9\-]/', '-', $teamName);
        
        // Mehrfache Bindestriche durch einen ersetzen
        $sanitized = preg_replace('/-+/', '-', $sanitized);
        
        // Am Anfang und Ende Bindestriche entfernen
        $sanitized = trim($sanitized, '-');
        
        // Kleinbuchstaben
        $sanitized = strtolower($sanitized);
        
        // Mindestens 1 Zeichen, maximal 50
        if (empty($sanitized)) {
            $sanitized = 'unknown';
        } elseif (strlen($sanitized) > 50) {
            $sanitized = substr($sanitized, 0, 50);
        }
        
        return $sanitized;
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }

    protected function extractModelSegmentFromNamespace($model): string
    {
        $className = get_class($model);
        $namespaceParts = explode('\\', $className);
        
        // Letzten Teil nehmen und kebab-case
        $lastPart = end($namespaceParts);
        return Str::kebab($lastPart);
    }

    protected function writeLog($message, $context = [])
    {
        $logEntry = date('Y-m-d H:i:s') . ' - ' . $message;
        if (!empty($context)) {
            $logEntry .= ' - ' . json_encode($context);
        }
        $logEntry .= PHP_EOL;
        
        file_put_contents(storage_path('logs/media-upload.log'), $logEntry, FILE_APPEND);
        
        // Auch in Laravel Log für Backup
        \Log::info($message, $context);
    }
}
