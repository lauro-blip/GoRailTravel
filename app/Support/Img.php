<?php

namespace App\Support;

use App\Models\Media;

/**
 * Turns a stored image reference into a URL this site serves itself.
 * Imported content remembers the original address; it is shown only once a local copy exists.
 */
class Img
{
    private static ?array $map = null;

    public static function url(?string $src): ?string
    {
        if (blank($src)) {
            return null;
        }
        if (! str_starts_with($src, 'http')) {
            return $src;
        }

        self::$map ??= Media::whereNotNull('source_url')->pluck('path', 'source_url')->all();

        return isset(self::$map[$src]) ? '/storage/'.self::$map[$src] : null;
    }

    /** @return list<string> */
    public static function urls(?array $sources): array
    {
        return array_values(array_filter(array_map(self::url(...), $sources ?? [])));
    }

    public static function forget(): void
    {
        self::$map = null;
    }

    /** Rewrites <img> tags in imported rich text; ones without a local copy are removed. */
    public static function html(?string $html): string
    {
        return preg_replace_callback('/<img\b[^>]*?\ssrc="([^"]*)"[^>]*>/i', function (array $m) {
            $url = self::url(html_entity_decode($m[1]));

            return $url ? '<img src="'.e($url).'" alt="" loading="lazy">' : '';
        }, $html ?? '');
    }
}
