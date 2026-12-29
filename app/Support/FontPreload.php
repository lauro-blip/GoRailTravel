<?php

namespace App\Support;

/**
 * The fonts every page uses, as built by Vite (their file names carry a hash), so the browser
 * fetches them together with the stylesheet. Without this they arrive one by one and each one
 * makes the browser lay the whole page out again.
 */
class FontPreload
{
    private const FILES = [
        'barlow-latin-400-normal', 'barlow-latin-500-normal', 'barlow-latin-600-normal', 'barlow-latin-700-normal',
        'barlow-condensed-latin-600-normal', 'inter-latin-wght-normal', 'jetbrains-mono-latin-700-normal',
    ];

    /** @return list<string> */
    public static function files(): array
    {
        static $found;

        return $found ??= collect(self::FILES)
            ->map(fn (string $name) => collect(glob(public_path("build/assets/{$name}-*.woff2")) ?: [])->first())
            ->filter()
            ->map(fn (string $file) => '/build/assets/'.basename($file))
            ->values()
            ->all();
    }
}
