<?php

namespace App\Support;

use App\Models\City;
use App\Models\Country;
use App\Models\UrlPath;

/** Builds the "Popular Countries" tiles and the cities grouped under their country, from the database. */
class CountryTiles
{
    /** @return array{countries: array<int, array<string, mixed>>, groups: array<string, array<int, array{name: string, path: ?string}>>}|null */
    public static function build(array $cards, array $cityNames): ?array
    {
        $paths = UrlPath::with('routable')->whereIn('path', array_column($cards, 'url'))->get()->keyBy('path');
        $countries = [];
        foreach ($cards as $card) {
            $country = $paths->get($card['url'] ?? '')?->routable;
            if (! $country instanceof Country || ! $country->is_published) {
                return null; // Not a list of countries: draw it the ordinary way.
            }
            $countries[] = [
                'name' => $country->name,
                'path' => $card['url'],
                'image' => Img::url($country->hero_image) ?? Img::url($card['image'] ?? null),
                'tours' => $country->packages()->published()->count(),
            ];
        }

        $groups = [];
        foreach (City::with(['country', 'urlPaths'])->whereIn('name', $cityNames)->get()->sortBy(fn ($c) => array_search($c->name, $cityNames)) as $city) {
            $groups[$city->country?->name ?? 'More places'][] = ['name' => $city->name, 'path' => $city->is_published ? $city->path() : null];
        }

        return ['countries' => $countries, 'groups' => $groups];
    }
}
