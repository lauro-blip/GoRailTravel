<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $guarded = ['id'];

    /** How a top-level item opens: a plain list, or one of the mega menu layouts. */
    public const LAYOUTS = [
        'dropdown' => 'Simple dropdown',
        'cards' => 'Cards grid with intro panel',
        'columns' => 'Columns with pictures',
        'destinations' => 'Destinations explorer (3 levels)',
        'builder' => 'Page builder (add widgets)',
        'custom' => 'Simple content (visual editor)',
    ];

    /** Badge pill colours: name => classes (dark and light headers both read well). */
    public const BADGE_COLORS = [
        'orange' => 'bg-orange text-navy',
        'blue' => 'bg-blue text-white',
        'green' => 'bg-green-600 text-white',
        'red' => 'bg-red-600 text-white',
    ];

    public function badgeClasses(): string
    {
        return self::BADGE_COLORS[$this->badge_color] ?? self::BADGE_COLORS['orange'];
    }

    protected function casts(): array
    {
        return ['new_tab' => 'boolean', 'is_visible' => 'boolean', 'builder' => 'array'];
    }

    /** Attributes for links that open in a new tab. */
    public function targetAttrs(): string
    {
        return $this->new_tab ? ' target="_blank" rel="noopener"' : '';
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id');
    }
}
