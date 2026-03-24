<?php

namespace RatoGuras\MediaLibrary\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RatoGuras\MediaLibrary\Http\Requests\MediaUploadRequest;
use RatoGuras\MediaLibrary\Http\Resources\MediaResource;
use RatoGuras\MediaLibrary\Models\Media;
use RatoGuras\MediaLibrary\Services\MediaService;

class MediaController extends Controller
{
    public function __construct(private readonly MediaService $mediaService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        $request->validate([
            'trashed' => ['sometimes', 'boolean'],
            'type_filter' => ['sometimes', 'string', 'in:image,video,audio,document,file'],
            'date_filter' => ['sometimes', 'string', 'in:today,week,month,year'],
            'search' => ['sometimes', 'string', 'max:255'],
            'folder_filter' => ['sometimes', 'string', 'max:255'],
            'collection' => ['sometimes', 'string', 'max:100'],
        ]);

        $filters = [
            'trashed' => $request->boolean('trashed', false),
            'type_filter' => $request->get('type_filter', $request->get('type')),
            'date_filter' => $request->get('date_filter'),
            'collection' => $request->get('collection'),
            'folder_filter' => $request->get('folder_filter', $request->get('directory')),
            'search' => $request->get('search'),
        ];

        $media = $this->mediaService->paginate($filters, (int) $request->get('per_page', 20));
        $folderFilter = media_library_sanitize_directory((string) ($filters['folder_filter'] ?? ''));

        if ($request->expectsJson() || $request->boolean('picker')) {
            $items = collect($media->items());
            $serialized = MediaResource::collection($items)->resolve();

            return response()->json([
                'medias' => $serialized,
                'data' => $serialized,
                'folders' => $filters['trashed'] ? [] : $this->mediaService->listFolders($folderFilter),
                'current_folder' => $folderFilter,
                'has_more' => $media->hasMorePages(),
                'current_page' => $media->currentPage(),
                'last_page' => $media->lastPage(),
                'per_page' => $media->perPage(),
                'total' => $media->total(),
            ]);
        }

        return view('media-library::index', [
            'media' => $media,
            'filters' => $filters,
            'folders' => $filters['trashed'] ? [] : $this->mediaService->listFolders($folderFilter),
            'currentFolder' => $folderFilter,
            'trashed' => $filters['trashed'],
        ]);
    }

    public function grid(Request $request): View
    {
        $filters = [
            'trashed' => $request->boolean('trashed', false),
            'type_filter' => $request->get('type_filter', $request->get('type')),
            'date_filter' => $request->get('date_filter'),
            'collection' => $request->get('collection'),
            'folder_filter' => $request->get('folder_filter', $request->get('directory')),
            'search' => $request->get('search'),
        ];

        $media = $this->mediaService->paginate($filters, (int) $request->get('per_page', 20));
        $folderFilter = media_library_sanitize_directory((string) ($filters['folder_filter'] ?? ''));

        return view('media-library::partials.media-grid', [
            'media' => $media,
            'folders' => $filters['trashed'] ? [] : $this->mediaService->listFolders($folderFilter),
            'currentFolder' => $folderFilter,
            'trashed' => $filters['trashed'],
        ]);
    }

    public function picker(Request $request): JsonResponse
    {
        $filters = [
            'trashed' => false,
            'type_filter' => $request->get('type_filter', $request->get('type')),
            'date_filter' => $request->get('date_filter'),
            'collection' => $request->get('collection'),
            'folder_filter' => $request->get('folder_filter', $request->get('directory')),
            'search' => $request->get('search'),
        ];

        $media = $this->mediaService->paginate($filters, (int) $request->get('per_page', 20));
        $folderFilter = media_library_sanitize_directory((string) ($filters['folder_filter'] ?? ''));
        $serialized = MediaResource::collection(collect($media->items()))->resolve();

        return response()->json([
            'medias' => $serialized,
            'data' => $serialized,
            'folders' => $this->mediaService->listFolders($folderFilter),
            'current_folder' => $folderFilter,
            'has_more' => $media->hasMorePages(),
            'current_page' => $media->currentPage(),
            'last_page' => $media->lastPage(),
            'per_page' => $media->perPage(),
            'total' => $media->total(),
        ]);
    }

    public function upload(MediaUploadRequest $request): JsonResponse
    {
        $media = $this->mediaService->upload($request->file('file'), [
            'disk' => $request->input('disk'),
            'directory' => $request->input('directory'),
            'folder' => $request->input('folder'),
            'subfolder' => $request->input('subfolder'),
            'collection' => $request->input('collection'),
            'title' => $request->input('title'),
            'alt_text' => $request->input('alt_text'),
            'metadata' => (array) $request->input('metadata', []),
        ]);

        return response()->json([
            'message' => 'Media uploaded successfully.',
            'data' => (new MediaResource($media))->resolve(),
        ], 201);
    }

    public function uploadFromUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url'],
            'disk' => ['nullable', 'string'],
            'directory' => ['nullable', 'string', 'max:255'],
            'folder' => ['nullable', 'string', 'max:255'],
            'subfolder' => ['nullable', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ]);

        $media = $this->mediaService->uploadFromUrl((string) $validated['url'], [
            'disk' => $validated['disk'] ?? null,
            'directory' => $validated['directory'] ?? null,
            'folder' => $validated['folder'] ?? null,
            'subfolder' => $validated['subfolder'] ?? null,
            'collection' => $validated['collection'] ?? null,
            'title' => $validated['title'] ?? null,
            'alt_text' => $validated['alt_text'] ?? null,
            'metadata' => $validated['metadata'] ?? [],
        ]);

        return response()->json([
            'message' => 'Media downloaded and stored successfully.',
            'data' => (new MediaResource($media))->resolve(),
        ], 201);
    }

    public function destroy(int $id): JsonResponse|RedirectResponse
    {
        $this->mediaService->delete($id);

        if (request()->expectsJson()) {
            return response()->json(['message' => 'Media deleted successfully.']);
        }

        return back()->with('status', 'Media deleted successfully.');
    }

    public function restore(int $id): JsonResponse
    {
        $media = $this->mediaService->restore($id);

        return response()->json([
            'message' => 'Media restored successfully.',
            'data' => (new MediaResource($media))->resolve(),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ]);

        $media = $this->mediaService->updateDetails($id, $validated);

        return response()->json([
            'message' => 'Media updated successfully.',
            'data' => (new MediaResource($media))->resolve(),
        ]);
    }

    public function createFolder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'folder' => ['required', 'string', 'max:120'],
            'disk' => ['nullable', 'string'],
        ]);

        $this->mediaService->createFolder($validated['folder'], $validated['disk'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Folder created successfully.',
            'folder' => media_library_sanitize_directory($validated['folder']),
        ]);
    }

    public function deleteFolder(Request $request, string $folder): JsonResponse
    {
        $request->validate([
            'disk' => ['nullable', 'string'],
        ]);

        $result = $this->mediaService->deleteFolder($folder, $request->input('disk'));

        return response()->json([
            'success' => true,
            'message' => 'Folder deleted successfully.',
            'folder' => $result['folder'],
            'deleted_records' => $result['deleted_records'],
        ]);
    }

    public function move(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'folder' => ['nullable', 'string', 'max:255'],
        ]);

        $media = $this->mediaService->move($id, (string) ($validated['folder'] ?? ''));

        return response()->json([
            'success' => true,
            'message' => 'Media moved successfully.',
            'data' => (new MediaResource($media))->resolve(),
        ]);
    }

    public function deleteByCollection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'collection' => ['required', 'string', 'max:100'],
            'directory' => ['nullable', 'string', 'max:255'],
        ]);

        $query = Media::query()->where('collection', $validated['collection']);

        if (!empty($validated['directory'])) {
            $query->where('directory', media_library_sanitize_directory($validated['directory']));
        }

        $deleted = 0;
        $query->get()->each(function (Media $item) use (&$deleted): void {
            if ($this->mediaService->delete($item)) {
                $deleted++;
            }
        });

        return response()->json([
            'message' => Str::plural('Media item', $deleted) . ' deleted successfully.',
            'deleted' => $deleted,
        ]);
    }
}
