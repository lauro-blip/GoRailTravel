<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /** Only rows that are switched on and confirmed genuine may appear publicly. */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_published', true)->whereNotNull('verified_at');
    }
}
