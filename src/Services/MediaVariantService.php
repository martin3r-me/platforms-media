<?php

namespace Platform\Media\Services;

use Platform\Media\Contracts\MediaVariantInterface;
use Platform\Media\Models\MediaFile;
use Platform\Media\Models\MediaImageVariant;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Illuminate\Support\Str;

class MediaVariantService implements MediaVariantInterface
{
    protected string $disk;
    protected ImageManager $imageManager;

    public function __construct()
    {
        $this->disk = config('media.storage.disk', 'wasabi');
        $this->imageManager = new ImageManager(new Driver());
    }

    public function generateVariants(MediaFile $mediaFile): array
    {
        if (!$this->supportsVariants($mediaFile)) {
            throw new \InvalidArgumentException('Datei unterstützt keine Bildvarianten');
        }

        \Log::info('MediaVariantService: Starting variant generation', [
            'media_file_id' => $mediaFile->id,
            'file_path' => $mediaFile->path
        ]);

        $variants = [];

        try {
            // Originalbild laden, um die Dimensionen zu prüfen
            $fileContent = Storage::disk($this->disk)->get($mediaFile->path);
            $originalImage = $this->imageManager->read($fileContent);
            $originalWidth = $originalImage->width();
            $originalHeight = $originalImage->height();
            $isPortrait = $originalHeight > $originalWidth;

            \Log::info('MediaVariantService: Image loaded', [
                'media_file_id' => $mediaFile->id,
                'original_width' => $originalWidth,
                'original_height' => $originalHeight,
                'is_portrait' => $isPortrait
            ]);

            // Definiere die Varianten basierend auf deinem funktionierenden Code
            $variantDefinitions = [
                // 4:3 Format
                '4_3_thumbnail' => [300, 225],
                '4_3_medium' => [800, 600],
                '4_3_large' => [1200, 900],
                '4_3_high_resolution' => [2400, 1800],
                
                // 16:9 Format
                '16_9_thumbnail' => [300, 169],
                '16_9_medium' => [800, 450],
                '16_9_large' => [1200, 675],
                '16_9_high_resolution' => [2400, 1350],
                
                // 1:1 Format
                '1_1_thumbnail' => [300, 300],
                '1_1_medium' => [800, 800],
                '1_1_large' => [1200, 1200],
                '1_1_high_resolution' => [2400, 2400],
                
                // 9:16 Format
                '9_16_thumbnail' => [300, 533],
                '9_16_medium' => [800, 1422],
                '9_16_large' => [1200, 2133],
                '9_16_high_resolution' => [2400, 4267],
                
                // 3:1 Format
                '3_1_thumbnail' => [300, 100],
                '3_1_medium' => [900, 300],
                '3_1_large' => [1500, 500],
                '3_1_high_resolution' => [3000, 1000],
                
                // Original Format (proportional)
                'original_thumbnail' => [300, 0],
                'original_medium' => [800, 0],
                'original_large' => [1200, 0],
                'original_high_resolution' => [2400, 0],
            ];

            foreach ($variantDefinitions as $variantName => $dimensions) {
                $width = $dimensions[0];
                $height = $dimensions[1];
                
                \Log::info('MediaVariantService: Generating variant', [
                    'media_file_id' => $mediaFile->id,
                    'variant_name' => $variantName,
                    'width' => $width,
                    'height' => $height,
                    'is_portrait' => $isPortrait
                ]);
                
                $variant = $this->generateVariant($mediaFile, $variantName, $width, $height, $isPortrait);
                $variants[] = $variant;
            }

            \Log::info('MediaVariantService: All variants generated', [
                'media_file_id' => $mediaFile->id,
                'variants_count' => count($variants)
            ]);

        } catch (\Exception $e) {
            \Log::error('MediaVariantService: Failed to generate variants', [
                'media_file_id' => $mediaFile->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            throw $e;
        }

        return $variants;
    }

    public function generateVariant(MediaFile $mediaFile, string $variantName, int $width, int $height = null, bool $isPortrait = false): MediaImageVariant
    {
        if (!$this->supportsVariants($mediaFile)) {
            throw new \InvalidArgumentException('Datei unterstützt keine Bildvarianten');
        }

        try {
            // Variante-Pfad generieren
            $variantPath = $this->generateVariantPath($mediaFile, $variantName);

            // Prüfen ob Quelldatei existiert
            if (!Storage::disk($this->disk)->exists($mediaFile->path)) {
                throw new \Exception("Source file not found: {$mediaFile->path}");
            }

            // Bild laden und verarbeiten
            $fileContent = Storage::disk($this->disk)->get($mediaFile->path);
            $image = $this->imageManager->read($fileContent);

            // Kluge Bildverarbeitung basierend auf deinem funktionierenden Code
            if ($isPortrait) {
                if (strpos($variantName, '_original') === false) {
                    // Für 4:3, 16:9, 1:1, 9:16, 3:1 Varianten: Verwende Padding
                    if ($height > 0) {
                        $image->contain($width, $height, 'ffffff');  // Weißes Padding
                    } else {
                        $image->scaleDown($width, null);  // Fallback für Original
                    }
                } else {
                    // Für Originalverhältnis: Proportional skalieren, wenn nötig
                    $image->scaleDown($width, null);
                }
            } else {
                // Querformat-Bilder: Zuschneiden auf gewünschtes Format
                if (strpos($variantName, '_original') === false) {
                    if ($height > 0) {
                        $image->cover($width, $height);  // Zuschneiden auf gewünschtes Format
                    } else {
                        $image->scaleDown($width, null);  // Fallback für Original
                    }
                } else {
                    // Für Originalverhältnis: Proportional skalieren
                    $image->scaleDown($width, null);
                }
            }

            // Format und Qualität
            $format = config('media.storage.image_variants.format', 'webp');
            $quality = config('media.storage.image_variants.quality', 90);

            // WebP Encoder
            $webpEncoder = new WebpEncoder($quality);

            // Bild speichern
            $encodedImageData = $image->encode($webpEncoder)->toString();
            Storage::disk($this->disk)->put($variantPath, $encodedImageData);

            // Manuelles Ermitteln der tatsächlichen Bildhöhe für alle Varianten
            $actualHeight = $image->height();  // Höhe der verarbeiteten Variante
            $actualWidth = $image->width();    // Breite der verarbeiteten Variante

            // Meta-Daten
            $meta = [
                'original_width' => $mediaFile->meta['width'] ?? null,
                'original_height' => $mediaFile->meta['height'] ?? null,
                'generated_at' => now()->toISOString(),
                'is_portrait' => $isPortrait,
            ];

            // MediaImageVariant erstellen oder aktualisieren
            $variant = MediaImageVariant::updateOrCreate(
                [
                    'media_file_id' => $mediaFile->id,
                    'variant_name' => $variantName,
                ],
                [
                    'file_path' => $variantPath,
                    'file_size' => strlen($encodedImageData),
                    'width' => $actualWidth,  // Tatsächliche Breite nach Verarbeitung
                    'height' => $actualHeight, // Tatsächliche Höhe nach Verarbeitung
                    'format' => $format,
                    'quality' => $quality,
                    'meta' => $meta,
                ]
            );

            return $variant;

        } catch (\Exception $e) {
            \Log::error('MediaVariantService: Failed to generate variant', [
                'media_file_id' => $mediaFile->id,
                'variant_name' => $variantName,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            throw $e;
        }
    }

    protected function generateVariantPath(MediaFile $mediaFile, string $variantName): string
    {
        $pathInfo = pathinfo($mediaFile->path);
        $filename = $pathInfo['filename'];
        $extension = config('media.storage.image_variants.format', 'webp');
        
        return $pathInfo['dirname'] . '/variants/' . $variantName . '_' . $filename . '.' . $extension;
    }

    public function deleteVariant(MediaImageVariant $variant): bool
    {
        // Datei vom Storage löschen
        $deleted = Storage::disk($this->disk)->delete($variant->file_path);

        if ($deleted) {
            $variant->delete();
        }

        return $deleted;
    }

    public function deleteAllVariants(MediaFile $mediaFile): bool
    {
        $variants = $mediaFile->imageVariants;
        $deleted = true;

        foreach ($variants as $variant) {
            if (!$this->deleteVariant($variant)) {
                $deleted = false;
            }
        }

        return $deleted;
    }

    public function getAvailableVariants(): array
    {
        $formats = config('media.storage.image_variants.formats', []);
        $available = [];
        
        foreach ($formats as $formatName => $sizes) {
            foreach ($sizes as $sizeName => $dimensions) {
                $available[] = $formatName . '_' . $sizeName;
            }
        }
        
        return $available;
    }

    public function getVariantUrl(MediaImageVariant $variant): string
    {
        return Storage::disk($this->disk)->url($variant->file_path);
    }

    public function supportsVariants(MediaFile $mediaFile): bool
    {
        return $mediaFile->isImage();
    }

    public function duplicateVariants(MediaFile $sourceFile, MediaFile $targetFile): array
    {
        if (!$this->supportsVariants($sourceFile) || !$this->supportsVariants($targetFile)) {
            return [];
        }

        $variants = [];
        $sourceVariants = $sourceFile->imageVariants;

        foreach ($sourceVariants as $sourceVariant) {
            // Variante-Pfad für Ziel-Datei generieren
            $targetVariantPath = $this->generateVariantPath($targetFile, $sourceVariant->variant_name);

            // Variante kopieren
            $copied = Storage::disk($this->disk)->copy($sourceVariant->file_path, $targetVariantPath);

            if ($copied) {
                // MediaImageVariant erstellen
                $variant = MediaImageVariant::create([
                    'media_file_id' => $targetFile->id,
                    'variant_name' => $sourceVariant->variant_name,
                    'file_path' => $targetVariantPath,
                    'file_size' => $sourceVariant->file_size,
                    'width' => $sourceVariant->width,
                    'height' => $sourceVariant->height,
                    'format' => $sourceVariant->format,
                    'quality' => $sourceVariant->quality,
                    'meta' => $sourceVariant->meta,
                ]);

                $variants[] = $variant;
            }
        }

        return $variants;
    }
}
