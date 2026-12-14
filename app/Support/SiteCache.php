<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the data every public page needs for a few minutes, so a visit is a couple of queries instead of dozens.
 * Any change made in the admin bumps a version number, which makes every saved copy stale at once.
 * Nothing is cached while a database transaction is open (the admin's "Preview changes" works inside one).
 */
class SiteCache
{
    private const TTL = 600;

    public static function remember(string $key, Closure $callback, int $ttl = self::TTL): mixed
    {
        $tests = app()->runningUnitTests();
        // The test runner wraps each test in one transaction; anything deeper is a preview.
        if (DB::transactionLevel() > ($tests ? 1 : 0) || ($tests && ! config('site.cache_in_tests', false))) {
            return $callback();
        }

        return Cache::remember('site.'.self::version().'.'.$key, $ttl, $callback);
    }

    private static ?int $version = null;

    public static function version(): int
    {
        return self::$version ??= (int) Cache::get('site.version', 1);
    }

    /** Call after any content change. */
    public static function bump(): void
    {
        self::$version = self::version() + 1;
        Cache::put('site.version', self::$version, 86400 * 30);
    }
}
