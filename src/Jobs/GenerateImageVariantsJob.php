<?php

namespace Platform\Media\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Platform\Media\Models\MediaFile;
use Platform\Media\Services\MediaVariantService;

class GenerateImageVariantsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 300; // 5 Minuten Timeout
    public $tries = 3; // 3 Versuche

    protected MediaFile $mediaFile;

    public function __construct(MediaFile $mediaFile)
    {
        $this->mediaFile = $mediaFile;
    }

    public function handle(MediaVariantService $variantService): void
    {
        try {
            Log::info('GenerateImageVariantsJob: Starting', [
                'media_file_id' => $this->mediaFile->id,
                'file_path' => $this->mediaFile->path,
                'mime_type' => $this->mediaFile->mimeType->mime_type ?? 'unknown'
            ]);

            // Prüfen ob MediaFile noch existiert
            if (!$this->mediaFile->exists) {
                Log::error('GenerateImageVariantsJob: MediaFile not found', [
                    'media_file_id' => $this->mediaFile->id
                ]);
                return;
            }

            // Prüfen ob es ein Bild ist
            if (!$this->mediaFile->isImage()) {
                Log::info('GenerateImageVariantsJob: Not an image, skipping', [
                    'media_file_id' => $this->mediaFile->id,
                    'mime_type' => $this->mediaFile->mimeType->mime_type ?? 'unknown'
                ]);
                
                // Trotzdem als generiert markieren
                $this->mediaFile->update(['variants_generated' => true]);
                return;
            }

            // Prüfen ob Quelldatei existiert
            if (!\Storage::disk($this->mediaFile->disk)->exists($this->mediaFile->path)) {
                Log::error('GenerateImageVariantsJob: Source file not found', [
                    'media_file_id' => $this->mediaFile->id,
                    'file_path' => $this->mediaFile->path,
                    'disk' => $this->mediaFile->disk
                ]);
                return;
            }

            Log::info('GenerateImageVariantsJob: File exists, starting variant generation');

            // Varianten generieren
            $variants = $variantService->generateVariants($this->mediaFile);

            Log::info('GenerateImageVariantsJob: Variants generated', [
                'media_file_id' => $this->mediaFile->id,
                'variants_count' => count($variants),
                'variant_names' => array_map(fn($v) => $v->variant_name, $variants)
            ]);

            // Als generiert markieren
            $this->mediaFile->update(['variants_generated' => true]);

            Log::info('GenerateImageVariantsJob: Completed successfully', [
                'media_file_id' => $this->mediaFile->id
            ]);

        } catch (\Exception $e) {
            Log::error('GenerateImageVariantsJob: Failed', [
                'media_file_id' => $this->mediaFile->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            // Job fehlschlagen lassen
            throw $e;
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('GenerateImageVariantsJob: Job failed permanently', [
            'media_file_id' => $this->mediaFile->id,
            'error' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine()
        ]);
    }
}
