<?php

use Illuminate\Support\Str;

if (!function_exists('media_library_sanitize_directory')) {
    function media_library_sanitize_directory(?string $directory): string
    {
        $directory = trim(str_replace('\\', '/', (string) $directory));

        $parts = array_filter(explode('/', $directory), static function ($part) {
            return $part !== '' && $part !== '.' && $part !== '..';
        });

        $clean = array_map(static fn(string $part) => Str::slug($part), $parts);

        return implode('/', array_filter($clean));
    }
}
