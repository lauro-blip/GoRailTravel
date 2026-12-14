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
        $items = MenuItem::where('is_visible', true)->orderBy('sort_order')->get();
        $byParent = $items->groupBy(fn (MenuItem $item) => $item->parent_id ?? 0);
        $items->each(fn (MenuItem $item) => $item->setRelation('kids', $byParent->get($item->id, collect())));

        return $byParent->get(0, collect())->groupBy('menu');
    }

    /** Tours chosen in a mega menu widget, in the order given. Cached for the request. */
    public static function packages(array $ids): Collection
    {
        static $cache = [];
        $key = implode(',', $ids);
        if (! isset($cache[$key])) {
            $found = \App\Models\Package::whereIn('id', $ids)->where('is_published', true)->with('urlPaths')->get()->keyBy('id');
            $cache[$key] = collect($ids)->map(fn ($id) => $found->get($id))->filter()->values();
        }

        return $cache[$key];
    }
}
