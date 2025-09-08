<?php

namespace Platform\Media\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Platform\Media\Models\MediaAttachment;

trait HasMedia
{
    /**
     * Polymorphe Beziehung zu Media Attachments
     */
    public function media(): MorphMany
    {
        return $this->morphMany(MediaAttachment::class, 'attachable')->with('file')->ordered();
    }

    /**
     * Media für bestimmte Rolle
     */
    public function mediaByRole(string $role): MorphMany
    {
        return $this->media()->role($role);
    }

    /**
     * Media für bestimmten Realm
     */
    public function mediaByRealm(string $realm): MorphMany
    {
        return $this->media()->realm($realm);
    }

    /**
     * Öffentliche Media
     */
    public function publicMedia(): MorphMany
    {
        return $this->media()->public();
    }

    /**
     * Interne Media
     */
    public function internalMedia(): MorphMany
    {
        return $this->media()->internal();
    }

    /**
     * Private Media
     */
    public function privateMedia(): MorphMany
    {
        return $this->media()->private();
    }

    /**
     * Bilder
     */
    public function images(): MorphMany
    {
        return $this->media()->whereHas('file.mimeType', function ($query) {
            $query->where('is_image', true);
        });
    }

    /**
     * Videos
     */
    public function videos(): MorphMany
    {
        return $this->media()->whereHas('file.mimeType', function ($query) {
            $query->where('is_video', true);
        });
    }

    /**
     * Dokumente
     */
    public function documents(): MorphMany
    {
        return $this->media()->whereHas('file.mimeType', function ($query) {
            $query->where('is_document', true);
        });
    }

    /**
     * Audio
     */
    public function audio(): MorphMany
    {
        return $this->media()->whereHas('file.mimeType', function ($query) {
            $query->where('is_audio', true);
        });
    }

    /**
     * Überschreibbare Methoden für Storage-Pfad-Konfiguration
     */
    public function mediaStorageModelSegment(): ?string
    {
        return null; // Standard: aus Namespace abgeleitet
    }

    public function mediaStorageIdSegment(): ?string
    {
        return null; // Standard: ID des Models
    }

    public function mediaStorageExtraSegments(): array
    {
        return []; // Standard: keine zusätzlichen Segmente
    }

    /**
     * Hilfsmethoden für Media-Management
     */
    public function attachMedia(int $mediaFileId, string $role = null, string $realm = 'private', int $position = 0): MediaAttachment
    {
        return $this->media()->create([
            'media_file_id' => $mediaFileId,
            'role' => $role,
            'realm' => $realm,
            'position' => $position,
        ]);
    }

    public function detachMedia(int $mediaFileId): bool
    {
        return $this->media()->where('media_file_id', $mediaFileId)->delete();
    }

    public function detachMediaByRole(string $role): int
    {
        return $this->media()->role($role)->delete();
    }

    public function hasMedia(int $mediaFileId): bool
    {
        return $this->media()->where('media_file_id', $mediaFileId)->exists();
    }

    public function hasMediaByRole(string $role): bool
    {
        return $this->media()->role($role)->exists();
    }
}
