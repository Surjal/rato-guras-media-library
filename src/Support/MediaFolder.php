<?php

namespace RatoGuras\MediaLibrary\Support;

class MediaFolder
{
    public static function baseByType(string $type): string
    {
        return match ($type) {
            MediaType::IMAGE => trim((string) config('media-library.image_directory', 'uploads/images'), '/'),
            MediaType::VIDEO => trim((string) config('media-library.video_directory', 'uploads/videos'), '/'),
            MediaType::AUDIO => trim((string) config('media-library.audio_directory', 'uploads/audio'), '/'),
            MediaType::DOCUMENT => trim((string) config('media-library.document_directory', 'uploads/documents'), '/'),
            default => trim((string) config('media-library.file_directory', 'uploads/files'), '/'),
        };
    }

    public static function thumbnailBase(): string
    {
        return trim((string) config('media-library.thumbnail_directory', 'uploads/thumbnails'), '/');
    }
}
