<?php

namespace Platform\Media\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaAttachment extends Model
{
    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'media_file_id',
        'role',
        'position',
        'realm',
        'access_scope_type',
        'access_scope_id',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'position' => 'integer',
    ];

    /**
     * Polymorphe Beziehung zum attachable Model
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Beziehung zur Media File
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }

    /**
     * Scope für bestimmte Rollen
     */
    public function scopeRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope für bestimmte Realms
     */
    public function scopeRealm($query, string $realm)
    {
        return $query->where('realm', $realm);
    }

    /**
     * Scope für öffentliche Dateien
     */
    public function scopePublic($query)
    {
        return $query->where('realm', 'public');
    }

    /**
     * Scope für interne Dateien
     */
    public function scopeInternal($query)
    {
        return $query->where('realm', 'internal');
    }

    /**
     * Scope für private Dateien
     */
    public function scopePrivate($query)
    {
        return $query->where('realm', 'private');
    }

    /**
     * Sortiert nach Position
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}
