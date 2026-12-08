<?php

namespace App\Support;

use App\Models\MenuItem;
use Illuminate\Support\Collection;

class Menus
{
    /**
     * All menus as trees, loaded with one query. Each item gets a "kids" collection.
     *
     * @return Collection<string, Collection<int, MenuItem>>
     */
    public static function all(): Collection
    {
        $items = MenuItem::orderBy('sort_order')->get();
        $byParent = $items->groupBy(fn (MenuItem $item) => $item->parent_id ?? 0);
        $items->each(fn (MenuItem $item) => $item->setRelation('kids', $byParent->get($item->id, collect())));

        return $byParent->get(0, collect())->groupBy('menu');
    }
}
