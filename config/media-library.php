<?php

return [
    'disk' => env('MEDIA_LIBRARY_DISK', env('FILESYSTEM_DISK', 'public')),

    'route_prefix' => env('MEDIA_LIBRARY_ROUTE_PREFIX', 'media-library'),

    'route_middleware' => array_filter(array_map('trim', explode(',', (string) env('MEDIA_LIBRARY_ROUTE_MIDDLEWARE', 'web,auth')))),

    'upload_directory' => 'uploads',
    'image_directory' => 'uploads/images',
    'thumbnail_directory' => 'uploads/thumbnails',
    'document_directory' => 'uploads/documents',
    'audio_directory' => 'uploads/audio',
    'video_directory' => 'uploads/videos',
    'file_directory' => 'uploads/files',

    'max_file_size' => 20480,

    'allowed_mime_types' => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain',
        'audio/mpeg',
        'audio/wav',
        'audio/ogg',
        'video/mp4',
        'video/quicktime',
        'video/x-msvideo',
        'video/x-ms-wmv',
        'application/octet-stream',
    ],

    'image_driver' => env('MEDIA_LIBRARY_IMAGE_DRIVER', 'gd'),
    'create_thumbnails' => env('MEDIA_LIBRARY_CREATE_THUMBNAILS', true),
    'thumbnail_width' => env('MEDIA_LIBRARY_THUMBNAIL_WIDTH', 300),
    'thumbnail_height' => env('MEDIA_LIBRARY_THUMBNAIL_HEIGHT', 300),

    'convert_images_to_webp' => env('MEDIA_LIBRARY_CONVERT_IMAGES_TO_WEBP', true),
    'webp_quality' => env('MEDIA_LIBRARY_WEBP_QUALITY', 85),
    'max_image_dimension' => env('MEDIA_LIBRARY_MAX_IMAGE_DIMENSION', 1920),
    'max_optimized_image_size' => env('MEDIA_LIBRARY_MAX_OPTIMIZED_IMAGE_SIZE', 1048576),

    'component_alias' => 'media-picker',

    'table_name' => 'media',
];
