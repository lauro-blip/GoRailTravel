<?php

namespace App\Support;

use App\Models\Package;
use Illuminate\Support\Collection;

/** The packages shown when a gallery picture is hovered: the ones that visit that place, then others in its country. */
class GalleryPackages
{
    /** Search words and country for each gallery place. Pictures not listed here are matched on their title. */
    private const PLACES = [
        'cliffs-of-moher' => ['Moher', 'ireland'],
        'cotswolds' => ['Cotswold', 'england'],
        'edinburgh' => ['Edinburgh', 'scotland'],
        'giants-causeway' => ['Causeway', 'ireland'],
        'conwy-castle' => ['Conwy', 'wales'],
        'lake-district' => ['Lake District', 'england'],
    ];

    public static function for(string $title, int $limit = 6): Collection
    {
        [$word, $country] = self::PLACES[str($title)->replace(['’', "'"], '')->slug()->value()] ?? [$title, null];

        $query = fn () => Package::published()->with('urlPaths')->orderBy('price');
        $direct = $query()->where(fn ($w) => $w->where('route', 'like', "%{$word}%")->orWhere('title', 'like', "%{$word}%")->orWhere('overnights', 'like', "%{$word}%"))->limit($limit)->get();
        $found = $direct;

        if ($found->count() < $limit) {
            $found = $found->merge($query()->whereNotIn('id', $found->pluck('id'))
                ->whereHas('itineraryDays', fn ($d) => $d->where('title', 'like', "%{$word}%")->orWhere('start_location', 'like', "%{$word}%")->orWhere('end_location', 'like', "%{$word}%")->orWhere('activities', 'like', "%{$word}%")->orWhere('body', 'like', "%{$word}%"))
                ->limit($limit - $found->count())->get());
        }
        if ($country && $found->count() < $limit) {
            $found = $found->merge($query()->whereNotIn('id', $found->pluck('id'))
                ->whereHas('countries', fn ($c) => $c->where('slug', $country))
                ->limit($limit - $found->count())->get());
        }

        return $found->filter(fn (Package $p) => $p->path())->take($limit)->values();
    }
}
