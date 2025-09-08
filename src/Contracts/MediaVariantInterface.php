<?php

namespace Platform\Media\Contracts;

use Platform\Media\Models\MediaFile;
use Platform\Media\Models\MediaImageVariant;

interface MediaVariantInterface
{
    /**
     * Alle Bildvarianten für eine Datei generieren
     */
    public function generateVariants(MediaFile $mediaFile): array;

    /**
     * Spezifische Bildvariante generieren
     */
    public function generateVariant(MediaFile $mediaFile, string $variantName, int $width, int $height = null): MediaImageVariant;

    /**
     * Variante löschen
     */
    public function deleteVariant(MediaImageVariant $variant): bool;

    /**
     * Alle Varianten einer Datei löschen
     */
    public function deleteAllVariants(MediaFile $mediaFile): bool;

    /**
     * Verfügbare Varianten-Namen abrufen
     */
    public function getAvailableVariants(): array;

    /**
     * Variante-URL generieren
     */
    public function getVariantUrl(MediaImageVariant $variant): string;

    /**
     * Prüfen ob Datei Bildvarianten unterstützt
     */
    public function supportsVariants(MediaFile $mediaFile): bool;
}
