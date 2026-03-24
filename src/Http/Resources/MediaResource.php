<?php

namespace RatoGuras\MediaLibrary\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $metadata = is_array($this->metadata) ? $this->metadata : [];

        return [
            'id' => $this->id,
            'file_name' => $this->file_name,
            'filename' => $this->file_name,
            'original_name' => $this->original_name,
            'file_path' => $this->file_path,
            'filepath' => $this->file_path,
            'thumbnail_path' => $this->thumbnail_path,
            'url' => $this->url,
            'thumbnail_url' => $this->thumbnail_url,
            'disk' => $this->disk,
            'directory' => $this->directory,
            'mime_type' => $this->mime_type,
            'extension' => $this->extension,
            'size' => $this->size,
            'filesize' => $this->size,
            'type' => $this->type,
            'collection' => $this->collection,
            'title' => $this->title,
            'alt_text' => $this->alt_text,
            'metadata' => $metadata,
            'is_image' => $this->isImage(),
            'is_document' => $this->isDocument(),
            'is_video' => $this->isVideo(),
            'is_audio' => $this->isAudio(),
            'formatted_date' => optional($this->created_at)?->format('M j, Y'),
            'dimensions' => $metadata['dimensions'] ?? null,
            'model_type' => $this->model_type,
            'model_id' => $this->model_id,
            'created_at' => optional($this->created_at)?->toISOString(),
            'updated_at' => optional($this->updated_at)?->toISOString(),
        ];
    }
}
