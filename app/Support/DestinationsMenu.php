<?php

namespace App\Support;

use App\Models\City;
use App\Models\Country;
use App\Models\MenuItem;
use App\Models\UrlPath;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the Destinations mega menu (region > country > city) from the site's own
 * pages, so every country lists its published cities and nothing points at a page that
 * does not exist. The region list and its order are kept as they are in the menu.
 */
class DestinationsMenu
{
    /** Most cities listed for one country; the country link leads to the rest. */
    public const MAX_CITIES = 12;

    public static function rebuild(): int
    {
        $group = MenuItem::where('menu', 'primary')->where('label', 'Explore By Region')->first();
        if (! $group) {
            return 0;
        }

        $regions = MenuItem::where('parent_id', $group->id)->orderBy('sort_order')->get();
        $paths = UrlPath::where('path', 'like', '/regions/%')->where('is_canonical', true)->get();
        $citiesByCountry = City::where('is_published', true)
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->get()->groupBy('country_id');
        $cityPaths = $paths->where('routable_type', City::class)->groupBy('routable_id');
        $countryPaths = $paths->where('routable_type', Country::class);
        $countries = Country::where('is_published', true)->get()->keyBy('id');

        $made = 0;
        DB::transaction(function () use ($regions, $countryPaths, $countries, $citiesByCountry, $cityPaths, &$made) {
            foreach ($regions as $region) {
                self::deleteBelow($region->id);

                $own = $countryPaths->filter(fn ($p) => self::isChild($p->path, $region->url))
                    ->filter(fn ($p) => $countries->has($p->routable_id))
                    ->sortBy(fn ($p) => $countries[$p->routable_id]->name);

                foreach ($own->values() as $i => $path) {
                    $country = $countries[$path->routable_id];
                    $row = self::add($region->id, $country->name, $path->path, $i);
                    $made++;

                    foreach ($citiesByCountry->get($country->id, collect())->take(self::MAX_CITIES)->values() as $n => $city) {
                        $options = $cityPaths->get($city->id, collect());
                        $url = ($options->first(fn ($p) => str_starts_with($p->path, $path->path)) ?? $options->first())?->path;
                        if ($url) {
                            self::add($row->id, $city->name, $url, $n);
                            $made++;
                        }
                    }
                }
            }
        });

        return $made;
    }

    /** True when $path is exactly one level below $parent, e.g. /regions/x/ and /regions/x/y/. */
    private static function isChild(string $path, ?string $parent): bool
    {
        return $parent && str_starts_with($path, $parent) && substr_count(trim(substr($path, strlen($parent)), '/'), '/') === 0
            && trim(substr($path, strlen($parent)), '/') !== '';
    }

    private static function deleteBelow(int $parentId): void
    {
        foreach (MenuItem::where('parent_id', $parentId)->pluck('id') as $id) {
            self::deleteBelow($id);
        }
        MenuItem::where('parent_id', $parentId)->delete();
    }

    private static function add(int $parentId, string $label, string $url, int $order): MenuItem
    {
        return MenuItem::create(['menu' => 'primary', 'parent_id' => $parentId, 'label' => $label, 'url' => $url, 'sort_order' => $order, 'is_visible' => true]);
    }
}
