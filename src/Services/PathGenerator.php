<?php

namespace RatoGuras\MediaLibrary\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RatoGuras\MediaLibrary\Support\MediaFolder;
use RatoGuras\MediaLibrary\Support\MediaType;

class PathGenerator
{
    public function __construct(private readonly Repository $config)
    {
    }

    public function generateFilePath(UploadedFile $file, array $options = []): array
    {
        $mimeType = (string) $file->getMimeType();
        $type = MediaType::detectFromMime($mimeType);
        $baseDirectory = MediaFolder::baseByType($type);

        $folder = media_library_sanitize_directory((string) ($options['folder'] ?? $options['directory'] ?? ''));
        $subfolder = media_library_sanitize_directory((string) ($options['subfolder'] ?? ''));
        $directory = media_library_sanitize_directory(implode('/', array_filter([$folder, $subfolder])));
        $collection = media_library_sanitize_directory((string) ($options['collection'] ?? ''));

        $pathSegments = array_filter([$baseDirectory, $directory ?: null]);
        $relativeDirectory = implode('/', $pathSegments);

        $originalName = $file->getClientOriginalName();
        $baseName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
        $extension = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
        $fileName = time() . '_' . ($baseName !== '' ? $baseName : Str::random(8));

        return [
            'type' => $type,
            'collection' => $collection !== '' ? $collection : null,
            'directory' => $directory !== '' ? $directory : null,
            'base_directory' => $baseDirectory,
            'relative_directory' => $relativeDirectory,
            'file_name_without_extension' => $fileName,
            'extension' => $extension,
            'full_file_name' => $fileName . ($extension !== '' ? '.' . $extension : ''),
        ];
    }

    public function thumbnailPathFor(string $filePath, string $extension = 'webp'): ?string
    {
        $imageBase = trim((string) $this->config->get('media-library.image_directory', 'uploads/images'), '/');
        $thumbBase = trim((string) $this->config->get('media-library.thumbnail_directory', 'uploads/thumbnails'), '/');

        if (!str_starts_with(trim($filePath, '/'), $imageBase . '/')) {
            return null;
        }

        $relative = trim(Str::after(trim($filePath, '/'), $imageBase . '/'), '/');
        if ($relative === '') {
            return null;
        }

        $directory = trim(dirname($relative), '.\\/');
        $baseName = pathinfo($relative, PATHINFO_FILENAME) . '.' . $extension;

        return trim($thumbBase . '/' . ($directory !== '' ? $directory . '/' : '') . $baseName, '/');
    }
}
