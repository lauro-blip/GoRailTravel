<?php

namespace App\Services;

use App\Models\Media;
use App\Support\Img;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/** Saves an image as resized WebP copies on the public disk and records it in the media library. */
class ImageStore
{
    private const MAX_WIDTH = 1600;

    private const SMALL_WIDTH = 640;

    /** Between the small and full copies, for phones with sharp screens. */
    public const MEDIUM_WIDTH = 1000;

    public function store(string $binary, string $name, array $attributes = []): Media
    {
        $info = @getimagesizefromstring($binary);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw new RuntimeException('Not a supported image (JPEG, PNG, WebP or GIF).');
        }
        // A very large picture would exhaust memory while being decoded.
        if ($info[0] * $info[1] > 40_000_000) {
            throw new RuntimeException('Image dimensions are too large.');
        }

        $source = imagecreatefromstring($binary) ?: throw new RuntimeException('Image could not be read.');
        imagepalettetotruecolor($source);

        $base = 'media/'.Str::limit(Str::slug(pathinfo($name, PATHINFO_FILENAME)), 60, '').'-'.substr(sha1($binary), 0, 10);
        [$path, $width, $height] = $this->write($source, $base.'.webp', self::MAX_WIDTH);
        $variants = [];
        if ($width > self::SMALL_WIDTH) {
            $variants[self::SMALL_WIDTH] = $this->write($source, $base.'-640.webp', self::SMALL_WIDTH)[0];
        }
        if ($width > self::MEDIUM_WIDTH) {
            $variants[self::MEDIUM_WIDTH] = $this->write($source, $base.'-1000.webp', self::MEDIUM_WIDTH)[0];
        }

        $media = Media::create(['path' => $path, 'width' => $width, 'height' => $height, 'variants' => $variants] + $attributes);
        Img::forget();

        return $media;
    }

    /** @return array{0: string, 1: int, 2: int} */
    private function write(\GdImage $source, string $path, int $max): array
    {
        $width = min($max, imagesx($source));
        $height = (int) round(imagesy($source) * $width / imagesx($source));

        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        ob_start();
        imagewebp($target, null, 76);
        Storage::disk('public')->put($path, ob_get_clean());

        return [$path, $width, $height];
    }
}
