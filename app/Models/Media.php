<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'is_placeholder' => 'boolean',
        ];
    }

    protected $table = 'media';
}
