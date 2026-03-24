<?php

namespace RatoGuras\MediaLibrary\Support;

class MediaType
{
    public const IMAGE = 'image';
    public const DOCUMENT = 'document';
    public const AUDIO = 'audio';
    public const VIDEO = 'video';
    public const FILE = 'file';

    public static function detectFromMime(?string $mimeType): string
    {
        $mimeType = strtolower((string) $mimeType);

        if (str_starts_with($mimeType, 'image/')) {
            return self::IMAGE;
        }

        if (str_starts_with($mimeType, 'video/')) {
            return self::VIDEO;
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return self::AUDIO;
        }

        if (str_starts_with($mimeType, 'application/') || str_starts_with($mimeType, 'text/')) {
            return self::DOCUMENT;
        }

        return self::FILE;
    }
}
