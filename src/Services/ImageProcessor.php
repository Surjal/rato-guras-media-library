<?php

namespace RatoGuras\MediaLibrary\Services;

use Illuminate\Contracts\Config\Repository;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Image;
use Intervention\Image\ImageManager;

class ImageProcessor
{
    private ImageManager $manager;

    public function __construct(private readonly Repository $config)
    {
        $this->manager = $this->resolveManager((string) $config->get('media-library.image_driver', 'gd'));
    }

    public function read(mixed $input): Image
    {
        return $this->manager->read($input);
    }

    public function optimizeToWebp(mixed $input): string
    {
        $image = $this->read($input);
        $maxDimension = (int) $this->config->get('media-library.max_image_dimension', 1920);
        $maxSize = (int) $this->config->get('media-library.max_optimized_image_size', 1048576);

        $image = $this->resizeIfNeeded($image, $maxDimension);

        $qualityLevels = [
            (int) $this->config->get('media-library.webp_quality', 85),
            70,
            60,
            50,
            40,
            30,
            20,
        ];

        $encoded = '';
        foreach ($qualityLevels as $quality) {
            $encoded = (string) $image->toWebp($quality);
            if (strlen($encoded) <= $maxSize) {
                return $encoded;
            }
        }

        $reductionFactor = 0.85;
        while (strlen($encoded) > $maxSize && $reductionFactor > 0.35) {
            $image = $image->resize(
                (int) max(1, floor($image->width() * $reductionFactor)),
                (int) max(1, floor($image->height() * $reductionFactor))
            );
            $encoded = (string) $image->toWebp((int) $this->config->get('media-library.webp_quality', 85));
            $reductionFactor -= 0.1;
        }

        return $encoded;
    }

    public function makeThumbnail(mixed $input): string
    {
        $image = $this->read($input);
        $width = (int) $this->config->get('media-library.thumbnail_width', 300);
        $height = (int) $this->config->get('media-library.thumbnail_height', 300);

        return (string) $image->cover($width, $height)->toWebp(80);
    }

    private function resolveManager(string $driver): ImageManager
    {
        if (strtolower($driver) === 'imagick') {
            try {
                return new ImageManager(new ImagickDriver());
            } catch (\Throwable) {
                return new ImageManager(new GdDriver());
            }
        }

        return new ImageManager(new GdDriver());
    }

    private function resizeIfNeeded(Image $image, int $maxDimension): Image
    {
        if ($image->width() <= $maxDimension && $image->height() <= $maxDimension) {
            return $image;
        }

        if ($image->width() >= $image->height()) {
            return $image->resize($maxDimension, (int) (($image->height() / $image->width()) * $maxDimension));
        }

        return $image->resize((int) (($image->width() / $image->height()) * $maxDimension), $maxDimension);
    }
}
