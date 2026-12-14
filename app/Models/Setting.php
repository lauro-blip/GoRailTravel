<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = \App\Support\SiteCache::remember('settings', fn () => static::query()->pluck('value', 'key')->all());

        return ($all[$key] ?? null) ?? $default;
    }
}
