<?php

namespace Platform\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaImageVariant extends Model
{
    protected $fillable = [
        'media_file_id',
        'variant_name',
        'file_path',
        'file_size',
        'width',
        'height',
        'format',
        'quality',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'quality' => 'integer',
    ];

    /**
     * Beziehung zur Media File
     */
    public function mediaFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }

    /**
     * Gibt die URL für die Variante zurück
     */
    public function getUrlAttribute(): string
    {
        return \Storage::disk($this->mediaFile->disk)->url($this->file_path);
    }

    /**
     * Gibt eine signed URL für die Variante zurück (für sicheren Zugriff)
     */
    public function getSignedUrlAttribute(): string
    {
        return \Storage::disk($this->mediaFile->disk)->temporaryUrl(
            $this->file_path,
            now()->addMinutes(60)
        );
    }

    /**
     * Gibt eine Download-URL für die Variante zurück
     */
    public function getDownloadUrlAttribute(): string
    {
        return route('media.variants.download', [
            'mediaFile' => $this->mediaFile->id,
            'variant' => $this->variant_name
        ]);
    }

    /**
     * Gibt die Größe in lesbarer Form zurück
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Scope für bestimmte Varianten
     */
    public function scopeVariant($query, string $variantName)
    {
        return $query->where('variant_name', $variantName);
    }

    /**
     * Scope für Thumbnails
     */
    public function scopeThumbnails($query)
    {
        return $query->where('variant_name', 'like', 'thumbnail_%');
    }

    /**
     * Scope für Medium-Größen
     */
    public function scopeMedium($query)
    {
        return $query->where('variant_name', 'like', 'medium_%');
    }

    /**
     * Scope für Large-Größen
     */
    public function scopeLarge($query)
    {
        return $query->where('variant_name', 'like', 'large_%');
    }

    /**
     * Scope für High-Resolution
     */
    public function scopeHighResolution($query)
    {
        return $query->where('variant_name', 'like', 'high_resolution_%');
    }

    /**
     * Scope für bestimmte Formate
     */
    public function scopeFormat($query, string $format)
    {
        return $query->where('format', $format);
    }
}
