<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UrlPath extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_canonical' => 'boolean',
            'sections' => 'array',
            'listing' => 'array',
        ];
    }

    public function routable(): MorphTo
    {
        return $this->morphTo();
    }
}
