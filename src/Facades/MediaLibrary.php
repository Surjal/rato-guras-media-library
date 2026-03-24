<?php

namespace RatoGuras\MediaLibrary\Facades;

use Illuminate\Support\Facades\Facade;

class MediaLibrary extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'media-library';
    }
}
