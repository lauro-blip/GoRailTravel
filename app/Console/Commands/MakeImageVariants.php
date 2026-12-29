<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\ImageStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MakeImageVariants extends Command
{
    protected $signature = 'images:variants {--limit=0 : Stop after this many images}';

    protected $description = 'Create the 1000px copy of library images that only have a small and a full size';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $done = $skipped = $failed = 0;

        Media::where('width', '>', ImageStore::MEDIUM_WIDTH)->orderBy('id')->each(function (Media $media) use ($disk, &$done, &$skipped, &$failed) {
            $variants = $media->variants ?? [];
            $target = preg_replace('/\.webp$/', '-1000.webp', $media->path);
            if (isset($variants[ImageStore::MEDIUM_WIDTH]) && $disk->exists($variants[ImageStore::MEDIUM_WIDTH])) {
                $skipped++;

                return;
            }
            if (($limit = (int) $this->option('limit')) && $done >= $limit) {
                return false;
            }

            try {
                $source = @imagecreatefromstring($disk->get($media->path)) ?: throw new \RuntimeException('unreadable');
                imagepalettetotruecolor($source);
                $width = ImageStore::MEDIUM_WIDTH;
                $height = (int) round(imagesy($source) * $width / imagesx($source));
                $copy = imagecreatetruecolor($width, $height);
                imagealphablending($copy, false);
                imagesavealpha($copy, true);
                imagecopyresampled($copy, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
                ob_start();
                imagewebp($copy, null, 76);
                $disk->put($target, ob_get_clean());
                imagedestroy($source);
                imagedestroy($copy);

                $variants[ImageStore::MEDIUM_WIDTH] = $target;
                $media->update(['variants' => $variants]);
                $done++;
            } catch (Throwable $e) {
                $failed++;
                $this->warn($media->path.' — '.$e->getMessage());
            }
        });

        $this->info("Created {$done}, already there {$skipped}, failed {$failed}.");

        return self::SUCCESS;
    }
}
