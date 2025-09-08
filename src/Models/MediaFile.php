<?php

namespace Platform\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

class MediaFile extends Model
{
    protected $fillable = [
        'disk',
        'path',
        'original_name',
        'hash',
        'mime_type_id',
        'file_size',
        'meta',
        'width',
        'height',
        'is_pool_file',
        'category',
        'variants_generated',
        'team_id',
    ];

    protected $casts = [
        'meta' => 'array',
        'is_pool_file' => 'boolean',
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'variants_generated' => 'boolean',
    ];

    /**
     * Beziehung zum MIME-Type
     */
    public function mimeType(): BelongsTo
    {
        return $this->belongsTo(MediaMimeType::class);
    }

    /**
     * Beziehung zu Attachments
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(MediaAttachment::class);
    }

    /**
     * Beziehung zu Image Variants
     */
    public function imageVariants(): HasMany
    {
        return $this->hasMany(MediaImageVariant::class);
    }

    /**
     * Polymorphe Beziehung zu attachable Models
     */
    public function attachables(): MorphMany
    {
        return $this->morphMany(MediaAttachment::class, 'attachable');
    }

    /**
     * Scope für Pool-Dateien
     */
    public function scopePoolFiles($query)
    {
        return $query->where('is_pool_file', true);
    }

    /**
     * Scope für Kontext-Dateien
     */
    public function scopeContextFiles($query)
    {
        return $query->where('is_pool_file', false);
    }

    /**
     * Scope für Bilder
     */
    public function scopeImages($query)
    {
        return $query->whereHas('mimeType', function ($q) {
            $q->where('is_image', true);
        });
    }

    /**
     * Scope für Videos
     */
    public function scopeVideos($query)
    {
        return $query->whereHas('mimeType', function ($q) {
            $q->where('is_video', true);
        });
    }

    /**
     * Scope für Dokumente
     */
    public function scopeDocuments($query)
    {
        return $query->whereHas('mimeType', function ($q) {
            $q->where('is_document', true);
        });
    }

    /**
     * Scope für Audio
     */
    public function scopeAudio($query)
    {
        return $query->whereHas('mimeType', function ($q) {
            $q->where('is_audio', true);
        });
    }

    /**
     * Scope für Team-spezifische Dateien
     */
    public function scopeForTeam($query, $teamId = null)
    {
        $teamId = $teamId ?? auth()->user()?->currentTeam?->id;
        
        if ($teamId) {
            return $query->where('team_id', $teamId);
        }
        
        return $query;
    }

    /**
     * Scope für aktuelle Team-Dateien
     */
    public function scopeCurrentTeam($query)
    {
        return $this->scopeForTeam($query);
    }

    /**
     * Prüft ob es sich um ein Bild handelt
     */
    public function isImage(): bool
    {
        return $this->mimeType?->is_image ?? false;
    }

    /**
     * Prüft ob es sich um ein Video handelt
     */
    public function isVideo(): bool
    {
        return $this->mimeType?->is_video ?? false;
    }

    /**
     * Prüft ob es sich um ein Dokument handelt
     */
    public function isDocument(): bool
    {
        return $this->mimeType?->is_document ?? false;
    }

    /**
     * Prüft ob es sich um Audio handelt
     */
    public function isAudio(): bool
    {
        return $this->mimeType?->is_audio ?? false;
    }

    /**
     * URL für öffentlichen Zugriff generieren
     */
    public function getUrlAttribute(): string
    {
        // Für öffentliche Dateien (pool) können wir eine signed URL generieren
        if ($this->is_pool_file) {
            return Storage::disk($this->disk)->temporaryUrl($this->path, now()->addMinutes(60));
        }
        
        // Für private/interne Dateien brauchen wir eine Route
        return route('media.files.show', $this);
    }

    /**
     * Public URL für direkten Zugriff (nur für Pool-Dateien)
     */
    public function getPublicUrlAttribute(): ?string
    {
        if (!$this->is_pool_file) {
            return null; // Nur Pool-Dateien können öffentlich sein
        }
        
        try {
            return Storage::disk($this->disk)->url($this->path);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Signed URL für temporären Zugriff
     */
    public function getSignedUrlAttribute(): string
    {
        return Storage::disk($this->disk)->temporaryUrl($this->path, now()->addMinutes(60));
    }

    /**
     * Download URL
     */
    public function getDownloadUrlAttribute(): string
    {
        return route('media.files.download', $this);
    }

        /**
     * Ermittelt den Kontext der Datei (an welches Model sie angehängt ist)
     */
    public function getContextAttribute(): ?array
    {
        if ($this->is_pool_file) {
            return null; // Pool-Dateien haben keinen spezifischen Kontext
        }

        // Suche nach Attachments dieser Datei
        $attachment = $this->attachments()->first();
        
        if (!$attachment) {
            return null;
        }

        $attachable = $attachment->attachable;
        
        if (!$attachable) {
            return null;
        }

        // Kontext-Informationen sammeln
        $context = [
            'model_type' => class_basename($attachable),
            'model_id' => $attachable->id,
            'attachment_role' => $attachment->role ?? 'attachment',
            'attachment_scope' => $attachment->scope ?? 'private',
        ];

        // Spezifische Informationen je nach Model-Typ
        switch (get_class($attachable)) {
            case \Platform\ActivityLog\Models\ActivityLogActivity::class:
                $context['display_name'] = 'Aktivität';
                $context['description'] = 'Angehängt an eine Aktivität';
                $context['url'] = null; // Aktivitäten haben keine direkte URL
                break;
                
            case \Platform\Planner\Models\PlannerTask::class:
                $context['display_name'] = 'Aufgabe';
                $context['description'] = "Aufgabe: {$attachable->title}";
                $context['url'] = route('planner.tasks.show', $attachable);
                break;
                
            case \Platform\Crm\Models\CrmContact::class:
                $context['display_name'] = 'Kontakt';
                $context['description'] = "Kontakt: {$attachable->fullname}";
                $context['url'] = route('crm.contacts.show', $attachable);
                break;
                
            case \Platform\Crm\Models\CrmCompany::class:
                $context['display_name'] = 'Firma';
                $context['description'] = "Firma: {$attachable->name}";
                $context['url'] = route('crm.companies.show', $attachable);
                break;
                
            default:
                $context['display_name'] = class_basename($attachable);
                $context['description'] = "Angehängt an {$context['display_name']}";
                $context['url'] = null;
        }

        return $context;
    }



    /**
     * Prüft ob die Datei einen Kontext hat
     */
    public function hasContext(): bool
    {
        return $this->context !== null;
    }

    /**
     * Gibt den Kontext-Namen für die Anzeige zurück
     */
    public function getContextDisplayNameAttribute(): string
    {
        if ($this->is_pool_file) {
            return 'Pool-Datei';
        }

        $context = $this->context;
        
        if (!$context) {
            return 'Unbekannter Kontext';
        }

        return $context['display_name'] ?? 'Angehängt';
    }

    /**
     * Gibt die Kontext-Beschreibung zurück
     */
    public function getContextDescriptionAttribute(): string
    {
        if ($this->is_pool_file) {
            return 'Zentrale Datei im Media Pool';
        }

        $context = $this->context;
        
        if (!$context) {
            return 'Kein Kontext verfügbar';
        }

        return $context['description'] ?? 'Angehängt an ein Objekt';
    }

    /**
     * Thumbnail URL für Vorschau (Original-Thumbnail)
     */
    public function getThumbnailUrlAttribute(): string
    {
        if (!$this->isImage()) {
            return $this->url; // Fallback für Nicht-Bilder
        }

        // Original-Thumbnail suchen
        $thumbnail = $this->imageVariants()
            ->where('variant_name', 'original_thumbnail')
            ->first();

        if ($thumbnail) {
            return Storage::disk($this->disk)->temporaryUrl($thumbnail->file_path, now()->addMinutes(60));
        }

        // Fallback auf Original
        return $this->url;
    }

    /**
     * Kleines Thumbnail URL (für Grid-Ansicht) - Original-Thumbnail
     */
    public function getSmallThumbnailUrlAttribute(): string
    {
        if (!$this->isImage()) {
            return $this->url;
        }

        // Original-Thumbnail für Grid-Ansicht
        $smallThumbnail = $this->imageVariants()
            ->where('variant_name', 'original_thumbnail')
            ->first();

        if ($smallThumbnail) {
            return Storage::disk($this->disk)->temporaryUrl($smallThumbnail->file_path, now()->addMinutes(60));
        }

        return $this->url;
    }

    /**
     * Mittleres Thumbnail URL (für Details-Ansicht) - Original-Medium
     */
    public function getMediumThumbnailUrlAttribute(): string
    {
        if (!$this->isImage()) {
            return $this->url;
        }

        // Original-Medium für Details-Ansicht
        $mediumThumbnail = $this->imageVariants()
            ->where('variant_name', 'original_medium')
            ->first();

        if ($mediumThumbnail) {
            return Storage::disk($this->disk)->temporaryUrl($mediumThumbnail->file_path, now()->addMinutes(60));
        }

        return $this->url;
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
     * Gibt den Gesamtspeicherplatz inkl. Varianten in MB zurück
     */
    public function getTotalSizeInMbAttribute(): float
    {
        $totalBytes = $this->file_size;
        
        // Varianten-Größen hinzufügen
        foreach ($this->imageVariants as $variant) {
            $totalBytes += $variant->file_size;
        }
        
        return round($totalBytes / (1024 * 1024), 2);
    }

    /**
     * Gibt den Gesamtspeicherplatz inkl. Varianten formatiert zurück
     */
    public function getTotalFormattedSizeAttribute(): string
    {
        $totalBytes = $this->file_size;
        
        // Varianten-Größen hinzufügen
        foreach ($this->imageVariants as $variant) {
            $totalBytes += $variant->file_size;
        }
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $totalBytes > 1024 && $i < count($units) - 1; $i++) {
            $totalBytes /= 1024;
        }
        
        return round($totalBytes, 2) . ' ' . $units[$i];
    }
}
