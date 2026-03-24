<?php

namespace RatoGuras\MediaLibrary\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RatoGuras\MediaLibrary\Models\Media;
use RatoGuras\MediaLibrary\Support\MediaType;

class MediaService
{
    public function __construct(
        private readonly FilesystemFactory $filesystem,
        private readonly Repository $config,
        private readonly ImageProcessor $imageProcessor,
        private readonly PathGenerator $pathGenerator,
    ) {
    }

    public function upload(UploadedFile $file, array $options = []): Media
    {
        $diskName = (string) ($options['disk'] ?? $this->config->get('media-library.disk', 'public'));
        $disk = $this->filesystem->disk($diskName);

        $pathData = $this->pathGenerator->generateFilePath($file, $options);
        $mimeType = (string) $file->getMimeType();
        $originalName = $file->getClientOriginalName();
        $size = $file->getSize();

        $filePath = $pathData['relative_directory'] . '/' . $pathData['full_file_name'];
        $thumbnailPath = null;
        $extension = $pathData['extension'];

        if (str_starts_with($mimeType, 'image/') && (bool) $this->config->get('media-library.convert_images_to_webp', true)) {
            $encoded = $this->imageProcessor->optimizeToWebp($file->getRealPath());
            $filePath = $pathData['relative_directory'] . '/' . $pathData['file_name_without_extension'] . '.webp';
            $extension = 'webp';
            $mimeType = 'image/webp';
            $size = strlen($encoded);
            $disk->put($filePath, $encoded);

            if ((bool) $this->config->get('media-library.create_thumbnails', true)) {
                $thumbnailPath = $this->pathGenerator->thumbnailPathFor($filePath, 'webp');
                if ($thumbnailPath) {
                    $disk->put($thumbnailPath, $this->imageProcessor->makeThumbnail($file->getRealPath()));
                }
            }
        } else {
            $disk->put($filePath, file_get_contents($file->getRealPath()));
        }

        $media = new Media([
            'file_name' => basename($filePath),
            'original_name' => $originalName,
            'file_path' => $filePath,
            'thumbnail_path' => $thumbnailPath,
            'disk' => $diskName,
            'directory' => $pathData['directory'],
            'mime_type' => $mimeType,
            'extension' => $extension ?: pathinfo($filePath, PATHINFO_EXTENSION),
            'size' => (int) $size,
            'type' => $pathData['type'],
            'collection' => $pathData['collection'] ?? null,
            'title' => (string) ($options['title'] ?? Str::title(pathinfo($originalName, PATHINFO_FILENAME))),
            'alt_text' => (string) ($options['alt_text'] ?? ''),
            'metadata' => (array) ($options['metadata'] ?? []),
        ]);

        if (($options['model'] ?? null) instanceof Model) {
            $this->attachToModel($media, $options['model']);
        }

        $media->save();

        return $media;
    }

    public function createFolder(string $folder, ?string $diskName = null): void
    {
        $folder = media_library_sanitize_directory($folder);
        if ($folder === '') {
            throw new \InvalidArgumentException('Invalid folder name.');
        }

        $disk = $this->filesystem->disk($diskName ?: (string) $this->config->get('media-library.disk', 'public'));

        foreach ($this->rootDirectories(true) as $root) {
            $disk->makeDirectory(trim($root . '/' . $folder, '/'));
        }
    }

    public function listFolders(string $parentFolder = '', ?string $diskName = null): array
    {
        $parentFolder = media_library_sanitize_directory($parentFolder);
        $disk = $this->filesystem->disk($diskName ?: (string) $this->config->get('media-library.disk', 'public'));
        $folders = [];

        foreach ($this->rootDirectories() as $root) {
            $basePath = $parentFolder !== '' ? trim($root . '/' . $parentFolder, '/') : $root;

            foreach ($disk->allDirectories($basePath) as $directory) {
                $relative = trim(Str::after($directory, $basePath), '/');
                if ($relative === '') {
                    continue;
                }

                $firstSegment = explode('/', $relative)[0];
                $path = $parentFolder !== ''
                    ? trim($parentFolder . '/' . $firstSegment, '/')
                    : $firstSegment;

                $folders[$path] = [
                    'name' => $firstSegment,
                    'path' => $path,
                ];
            }
        }

        $items = array_values($folders);
        usort($items, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $items;
    }

    public function deleteFolder(string $folder, ?string $diskName = null): array
    {
        $folder = media_library_sanitize_directory($folder);
        if ($folder === '') {
            throw new \InvalidArgumentException('Invalid folder name.');
        }

        $diskName = $diskName ?: (string) $this->config->get('media-library.disk', 'public');
        $disk = $this->filesystem->disk($diskName);
        $deletedRecords = 0;

        foreach ($this->rootDirectories() as $root) {
            $prefix = trim($root . '/' . $folder, '/') . '/';

            Media::query()
                ->where('disk', $diskName)
                ->where('file_path', 'like', $prefix . '%')
                ->get()
                ->each(function (Media $media) use (&$deletedRecords): void {
                    if (!$media->trashed()) {
                        $media->delete();
                        $deletedRecords++;
                    }
                });
        }

        foreach ($this->rootDirectories(true) as $root) {
            $path = trim($root . '/' . $folder, '/');
            if ($disk->exists($path)) {
                $disk->deleteDirectory($path);
            }
        }

        return [
            'folder' => $folder,
            'deleted_records' => $deletedRecords,
        ];
    }

    public function move(Media|int $media, string $folder): Media
    {
        $mediaModel = $media instanceof Media ? $media : Media::query()->findOrFail($media);
        $folder = media_library_sanitize_directory($folder);

        $disk = $this->filesystem->disk($mediaModel->disk ?: (string) $this->config->get('media-library.disk', 'public'));
        $root = $this->rootDirectoryForMedia($mediaModel);
        $destinationDirectory = $folder !== '' ? trim($root . '/' . $folder, '/') : $root;

        $disk->makeDirectory($destinationDirectory);
        $destinationPath = $this->generateUniquePath($disk, $destinationDirectory, (string) $mediaModel->file_name);

        if ($destinationPath !== $mediaModel->file_path) {
            if ($disk->exists((string) $mediaModel->file_path)) {
                $disk->move((string) $mediaModel->file_path, $destinationPath);
            }

            if ($mediaModel->thumbnail_path && $disk->exists($mediaModel->thumbnail_path)) {
                $thumbFileName = basename($mediaModel->thumbnail_path);
                $thumbDestinationDir = trim((string) $this->config->get('media-library.thumbnail_directory', 'uploads/thumbnails') . '/' . $folder, '/');
                $disk->makeDirectory($thumbDestinationDir);
                $thumbDestinationPath = trim($thumbDestinationDir . '/' . $thumbFileName, '/');
                $disk->move($mediaModel->thumbnail_path, $thumbDestinationPath);
                $mediaModel->thumbnail_path = $thumbDestinationPath;
            }

            $mediaModel->file_path = $destinationPath;
            $mediaModel->file_name = basename($destinationPath);
        }

        $mediaModel->directory = $folder !== '' ? $folder : null;
        $mediaModel->save();

        return $mediaModel->fresh();
    }

    public function restore(Media|int $media): Media
    {
        $mediaModel = $media instanceof Media ? $media : Media::withTrashed()->findOrFail($media);
        if ($mediaModel->trashed()) {
            $mediaModel->restore();
        }

        return $mediaModel->fresh();
    }

    public function updateDetails(Media|int $media, array $data): Media
    {
        $mediaModel = $media instanceof Media ? $media : Media::query()->findOrFail($media);

        $payload = array_filter([
            'title' => $data['title'] ?? null,
            'alt_text' => $data['alt_text'] ?? null,
        ], static fn($value) => $value !== null);

        if (!empty($data['file_name'])) {
            $oldPath = (string) $mediaModel->file_path;
            $disk = $this->filesystem->disk($mediaModel->disk ?: (string) $this->config->get('media-library.disk', 'public'));
            $newFileName = media_library_sanitize_directory((string) pathinfo($data['file_name'], PATHINFO_FILENAME));
            $extension = $mediaModel->extension ?: pathinfo($oldPath, PATHINFO_EXTENSION);
            $fileName = $newFileName . ($extension ? '.' . $extension : '');

            if ($newFileName !== '') {
                $targetDirectory = trim((string) dirname($oldPath), '.\\/');
                $targetPath = $this->generateUniquePath($disk, $targetDirectory, $fileName);

                if ($disk->exists($oldPath) && $targetPath !== $oldPath) {
                    $disk->move($oldPath, $targetPath);
                }

                $payload['file_name'] = basename($targetPath);
                $payload['file_path'] = $targetPath;
            }
        }

        if (array_key_exists('metadata', $data) && is_array($data['metadata'])) {
            $payload['metadata'] = $data['metadata'];
        }

        $mediaModel->update($payload);

        return $mediaModel->fresh();
    }

    public function uploadFromUrl(string $url, array $options = []): Media
    {
        $response = Http::withOptions(['allow_redirects' => true])->get($url);
        if (!$response->successful()) {
            throw new \RuntimeException('Could not download media from URL: ' . $url);
        }

        $name = basename(parse_url($url, PHP_URL_PATH) ?: ('download-' . time()));
        $tempPath = tempnam(sys_get_temp_dir(), 'ml_');
        file_put_contents($tempPath, $response->body());

        $uploaded = new UploadedFile(
            $tempPath,
            $name,
            $response->header('Content-Type') ?: null,
            null,
            true
        );

        try {
            return $this->upload($uploaded, $options);
        } finally {
            @unlink($tempPath);
        }
    }

    public function attachToModel(Media $media, Model $model): Media
    {
        $media->model()->associate($model);

        return $media;
    }

    public function list(array $filters = []): Builder
    {
        $query = !empty($filters['trashed'])
            ? Media::onlyTrashed()
            : Media::query();

        $typeFilter = $filters['type_filter'] ?? $filters['type'] ?? null;
        if (!empty($typeFilter)) {
            $query->where('type', $typeFilter);
        }

        if (!empty($filters['collection'])) {
            $query->where('collection', $filters['collection']);
        }

        if (!empty($filters['search'])) {
            $search = (string) $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'like', "%{$search}%")
                    ->orWhere('original_name', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        $folderFilter = media_library_sanitize_directory((string) ($filters['folder_filter'] ?? $filters['directory'] ?? ''));
        $roots = $this->rootDirectories();

        if ($folderFilter !== '') {
            $query->where(function (Builder $q) use ($roots, $folderFilter): void {
                foreach ($roots as $root) {
                    $base = trim($root . '/' . $folderFilter, '/') . '/';
                    $q->orWhere(function (Builder $sub) use ($base): void {
                        $sub->where('file_path', 'like', $base . '%')
                            ->where('file_path', 'not like', $base . '%/%');
                    });
                }
            });
        } else {
            $query->where(function (Builder $q) use ($roots): void {
                foreach ($roots as $root) {
                    $base = trim($root, '/') . '/';
                    $q->orWhere(function (Builder $sub) use ($base): void {
                        $sub->where('file_path', 'like', $base . '%')
                            ->where('file_path', 'not like', $base . '%/%');
                    });
                }
            });
        }

        $dateFilter = $filters['date_filter'] ?? null;
        if (!empty($dateFilter)) {
            $now = now();
            match ($dateFilter) {
                'today' => $query->whereDate('created_at', $now->toDateString()),
                'week' => $query->where('created_at', '>=', $now->copy()->subWeek()),
                'month' => $query->where('created_at', '>=', $now->copy()->subMonth()),
                'year' => $query->where('created_at', '>=', $now->copy()->subYear()),
                default => null,
            };
        }

        return $query->latest();
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->list($filters)->paginate($perPage);
    }

    public function delete(Media|int $media): bool
    {
        $mediaModel = $media instanceof Media ? $media : Media::withTrashed()->findOrFail($media);
        $disk = $this->filesystem->disk($mediaModel->disk ?: $this->config->get('media-library.disk', 'public'));

        if ($mediaModel->trashed()) {
            if ($mediaModel->file_path && $disk->exists($mediaModel->file_path)) {
                $disk->delete($mediaModel->file_path);
            }

            if ($mediaModel->thumbnail_path && $disk->exists($mediaModel->thumbnail_path)) {
                $disk->delete($mediaModel->thumbnail_path);
            }

            return (bool) $mediaModel->forceDelete();
        }

        return (bool) $mediaModel->delete();
    }

    public function url(Media $media): ?string
    {
        return $media->url;
    }

    private function rootDirectories(bool $includeThumbnail = false): array
    {
        $roots = [
            trim((string) $this->config->get('media-library.image_directory', 'uploads/images'), '/'),
            trim((string) $this->config->get('media-library.video_directory', 'uploads/videos'), '/'),
            trim((string) $this->config->get('media-library.audio_directory', 'uploads/audio'), '/'),
            trim((string) $this->config->get('media-library.document_directory', 'uploads/documents'), '/'),
            trim((string) $this->config->get('media-library.file_directory', 'uploads/files'), '/'),
        ];

        if ($includeThumbnail) {
            $roots[] = trim((string) $this->config->get('media-library.thumbnail_directory', 'uploads/thumbnails'), '/');
        }

        return array_values(array_unique(array_filter($roots)));
    }

    private function rootDirectoryForMedia(Media $media): string
    {
        return match ($media->type ?: MediaType::detectFromMime($media->mime_type)) {
            MediaType::IMAGE => trim((string) $this->config->get('media-library.image_directory', 'uploads/images'), '/'),
            MediaType::VIDEO => trim((string) $this->config->get('media-library.video_directory', 'uploads/videos'), '/'),
            MediaType::AUDIO => trim((string) $this->config->get('media-library.audio_directory', 'uploads/audio'), '/'),
            MediaType::DOCUMENT => trim((string) $this->config->get('media-library.document_directory', 'uploads/documents'), '/'),
            default => trim((string) $this->config->get('media-library.file_directory', 'uploads/files'), '/'),
        };
    }

    private function generateUniquePath($disk, string $directory, string $filename): string
    {
        $directory = trim($directory, '/');
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        $candidate = trim($directory . '/' . $filename, '/');
        $counter = 1;

        while ($disk->exists($candidate)) {
            $suffix = '-' . $counter;
            $nextFile = $extension !== '' ? $name . $suffix . '.' . $extension : $name . $suffix;
            $candidate = trim($directory . '/' . $nextFile, '/');
            $counter++;
        }

        return $candidate;
    }
}
