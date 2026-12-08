<?php

namespace App\Models\Concerns;

use App\Models\UrlPath;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasUrlPaths
{
    public function urlPaths(): MorphMany
    {
        return $this->morphMany(UrlPath::class, 'routable');
    }

    /** Canonical public path, including the trailing slash, or null if the record has no page. */
    public function path(): ?string
    {
        return $this->urlPaths->sortByDesc('is_canonical')->first()?->path;
    }
}
