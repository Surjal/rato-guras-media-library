<?php

namespace RatoGuras\MediaLibrary\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use RatoGuras\MediaLibrary\Models\Media;
use RatoGuras\MediaLibrary\Services\MediaService;

trait HasMedia
{
    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'model');
    }

    public function attachMedia($file, array $options = []): Media
    {
        $service = app(MediaService::class);

        if (!$file instanceof UploadedFile) {
            throw new \InvalidArgumentException('attachMedia expects an instance of UploadedFile.');
        }

        $options['model'] = $this;

        return $service->upload($file, $options);
    }

    public function attachMediaFromRequest(string $field, array $options = []): ?Media
    {
        $file = request()->file($field);
        if (!$file instanceof UploadedFile) {
            return null;
        }

        return $this->attachMedia($file, $options);
    }

    public function getMedia($collection = null)
    {
        $query = $this->media();

        if ($collection !== null) {
            $query->where('collection', $collection);
        }

        return $query->get();
    }

    public function getFirstMedia($collection = null): ?Media
    {
        $query = $this->media();

        if ($collection !== null) {
            $query->where('collection', $collection);
        }

        return $query->latest()->first();
    }

    public function deleteMedia($mediaId): bool
    {
        $media = $this->media()->whereKey($mediaId)->first();
        if (!$media) {
            return false;
        }

        return app(MediaService::class)->delete($media);
    }

    public function clearMedia($collection = null): int
    {
        $query = $this->media();
        if ($collection !== null) {
            $query->where('collection', $collection);
        }

        $count = 0;
        $query->get()->each(function (Media $media) use (&$count) {
            if (app(MediaService::class)->delete($media)) {
                $count++;
            }
        });

        return $count;
    }
}
