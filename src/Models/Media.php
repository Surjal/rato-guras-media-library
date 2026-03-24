<?php

namespace RatoGuras\MediaLibrary\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Media extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'file_name',
        'original_name',
        'file_path',
        'thumbnail_path',
        'disk',
        'directory',
        'mime_type',
        'extension',
        'size',
        'type',
        'collection',
        'title',
        'alt_text',
        'metadata',
        'model_type',
        'model_id',
    ];

    protected $casts = [
        'metadata' => 'array',
        'size' => 'integer',
    ];

    public function getTable(): string
    {
        return (string) config('media-library.table_name', 'media');
    }

    protected $appends = [
        'url',
        'thumbnail_url',
    ];

    public function model(): MorphTo
    {
        return $this->morphTo();
    }

    public function getUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        $disk = Storage::disk($this->disk ?: config('media-library.disk'));

        if (method_exists($disk, 'url')) {
            return $disk->url($this->file_path);
        }

        return url('/storage/' . ltrim($this->file_path, '/'));
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if (!$this->thumbnail_path) {
            return null;
        }

        $disk = Storage::disk($this->disk ?: config('media-library.disk'));

        if (method_exists($disk, 'url')) {
            return $disk->url($this->thumbnail_path);
        }

        return url('/storage/' . ltrim($this->thumbnail_path, '/'));
    }

    public function isImage(): bool
    {
        return Str::startsWith((string) $this->mime_type, 'image/');
    }

    public function isVideo(): bool
    {
        return Str::startsWith((string) $this->mime_type, 'video/');
    }

    public function isAudio(): bool
    {
        return Str::startsWith((string) $this->mime_type, 'audio/');
    }

    public function isDocument(): bool
    {
        $mime = (string) $this->mime_type;

        return Str::startsWith($mime, 'application/') || Str::startsWith($mime, 'text/');
    }
}
