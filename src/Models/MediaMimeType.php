<?php

namespace Platform\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaMimeType extends Model
{
    protected $fillable = [
        'mime_type',
        'description',
        'extension',
        'is_image',
        'is_video',
        'is_document',
        'is_audio',
    ];

    protected $casts = [
        'is_image' => 'boolean',
        'is_video' => 'boolean',
        'is_document' => 'boolean',
        'is_audio' => 'boolean',
    ];

    /**
     * Beziehung zu Media Files
     */
    public function mediaFiles(): HasMany
    {
        return $this->hasMany(MediaFile::class);
    }

    /**
     * Scope für Bild-MIME-Types
     */
    public function scopeImages($query)
    {
        return $query->where('is_image', true);
    }

    /**
     * Scope für Video-MIME-Types
     */
    public function scopeVideos($query)
    {
        return $query->where('is_video', true);
    }

    /**
     * Scope für Dokument-MIME-Types
     */
    public function scopeDocuments($query)
    {
        return $query->where('is_document', true);
    }

    /**
     * Scope für Audio-MIME-Types
     */
    public function scopeAudio($query)
    {
        return $query->where('is_audio', true);
    }
}
