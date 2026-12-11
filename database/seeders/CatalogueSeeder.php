<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Region;
use App\Models\Setting;
use App\Models\Term;
use App\Models\UrlPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Loads the content exported from the previous WordPress site (database/data/*.json).
 * Safe to run again: existing records and URLs are left as the admin last saved them.
 */
class CatalogueSeeder extends Seeder
{
    /** Feed taxonomy => our term type, and the folder its landing pages live under. */
    private const TERM_TYPES = [
        'travel-style-package' => ['travel-style', 'travel-style'],
        'by-traveler-types' => ['traveler-type', 'by-traveler'],
        'signature-collection-train-lists' => ['collection', 'signature-collection'],
        'train-experience-list-types' => ['famous-train', 'famous-train'],
        'journey-type-list' => ['journey-type', 'journey-type'],
        'tour-type' => ['tour-type', null],
    ];

    /** Landing page slug => term slug stem, where the two are spelled differently. */
    private const TERM_ALIASES = [
        'honeymoon-travellers' => 'honeymoon-traveler',
        'solo-travelers' => 'solo-travel',
    ];

    /** The twelve homepage destination cards, in order: slug => [tagline, cities shown]. */
    private const HOME_COUNTRIES = [
        'ireland' => ['The Emerald Isle', ['Dublin', 'Cork', 'Ring of Kerry', 'Killarney', 'Galway', 'Limerick']],
        'scotland' => ['Land of Legends', ['Edinburgh', 'Glasgow', 'Inverness', 'Stirling', 'Fort William', 'Skye']],
        'england' => ['Classic & Cultural', ['London', 'Bath', 'York', 'Oxford', 'Cambridge', 'Liverpool']],
        'wales' => ['Wild & Wondrous', ['Cardiff', 'Snowdonia', 'Llandudno', 'Conwy', 'Tenby', 'Brecon Beacons']],
        'france' => ['Timeless & Elegant', ['Paris', 'Lyon', 'Provence', 'Bordeaux', 'Nice', 'Strasbourg']],
        'portugal' => ['Coastal & Colorful', ['Lisbon', 'Porto', 'Douro Valley', 'Sintra', 'Coimbra', 'Faro']],
        'spain' => ['Vibrant & Diverse', ['Madrid', 'Barcelona', 'Seville', 'Granada', 'Valencia', 'San Sebastián']],
        'italy' => ['Historic & Iconic', ['Rome', 'Florence', 'Venice', 'Milan', 'Cinque Terre', 'Naples']],
        'greece' => ['Historic & Scenic', ['Athens', 'Thessaloniki', 'Volos', 'Kalambaka', 'Santorini', 'Mykonos']],
        'austria' => ['Alpine & Elegant', ['Vienna', 'Salzburg', 'Innsbruck', 'Hallstatt', 'Graz', 'Zell am See']],
        'norway' => ['Fjords & Adventure', ['Oslo', 'Bergen', 'Flåm', 'Trondheim', 'Stavanger', 'Tromsø']],
        'switzerland' => ['Majestic & Iconic', ['Zurich', 'Geneva', 'Lucerne', 'Interlaken', 'Zermatt', 'Montreux']],
    ];

    private const TRENDING = [
        'Echoes of History: Paris, Normandy & Britain’s Timeless Treasures',
        'Classic Capitals of Western Europe',
        'Scenic Rails of England & Wales',
        'Across England',
        'Discover England',
        'Journey Through Northern England',
    ];

    /** Leftover test and draft pages that must not be public. */
    private const HIDDEN_PAGES = [
        'testing-page', 'testing-page-2', 'test', 'home-old', 'mobile-menu-test', 'mega-menu-test',
        'search-location-by-map-test',
    ];

    /** The previous site's home page title and description. */
    private const HOME_SEO = [
        'seo_title' => 'Best Train Tours & Rail Vacations Worldwide | GoRail Travel',
        'meta_description' => 'Book the best train tours and rail vacations worldwide. Explore scenic rail journeys, luxury trains, and unforgettable travel experiences with GoRail Travel.',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $terms = $this->data('terms');
            $pages = $this->data('pages');

            $maps = $this->seedTaxonomies($terms);
            $this->seedPages($pages, $maps);
            $this->seedHomeSeo();
            $this->seedPackages($this->data('packages'), $maps);
            $this->seedPosts($this->data('posts'));
            $this->seedPageContent($this->data('page_content'));
            $this->seedListings($this->data('listings'));
            $this->seedListingOrder($this->data('listings'));
        });
    }

    private function data(string $name): array
    {
        return json_decode(file_get_contents(database_path("data/{$name}.json")), true, 512, JSON_THROW_ON_ERROR);
    }

    private function url(Model $record, string $path, bool $canonical = true): void
    {
        UrlPath::firstOrCreate(['path' => $path], [
            'routable_type' => $record->getMorphClass(),
            'routable_id' => $record->getKey(),
            'is_canonical' => $canonical,
        ]);
    }

    private function listing(string $model, array $row, array $match, array $extra = []): Model
    {
        return $model::firstOrCreate($match, [
            'wp_id' => $row['wp_id'] ?? null,
            'name' => $row['name'],
            'intro' => $row['description'] ?? null,
            ...$extra,
        ]);
    }

    /** @return array<string, array<int, int>> feed taxonomy => [feed id => our id] */
    private function seedTaxonomies(array $terms): array
    {
        $maps = [];

        foreach ($terms['region'] as $order => $row) {
            if ($row['slug'] === 'mediteranian') {
                $row['name'] = 'Mediterranean';
                $row['slug'] = 'mediterranean';
            }
            $region = $this->listing(Region::class, $row, ['slug' => $row['slug']], ['sort_order' => $order]);
            $this->url($region, $row['path'], false);
            $maps['region'][$row['wp_id']] = $region->id;
        }

        foreach ($terms['country'] as $row) {
            $country = $this->listing(Country::class, $row, ['slug' => $row['slug']]);
            $this->url($country, $row['path'], false);
            $maps['country'][$row['wp_id']] = $country->id;
        }

        $order = 0;
        foreach (self::HOME_COUNTRIES as $slug => [$tagline, $cities]) {
            Country::updateOrCreate(['slug' => $slug], [
                'name' => Str::title($slug),
                'tagline' => $tagline,
                'popular_cities' => $cities,
                'is_featured' => true,
                'sort_order' => ++$order,
            ]);
        }

        foreach ($terms['cities'] as $row) {
            $city = $this->listing(City::class, $row, ['slug' => $row['slug']]);
            $this->url($city, $row['path'], false);
            $maps['cities'][$row['wp_id']] = $city->id;
        }

        foreach (self::TERM_TYPES as $taxonomy => [$type]) {
            foreach ($terms[$taxonomy] as $order => $row) {
                $term = $this->listing(Term::class, $row, ['type' => $type, 'slug' => $row['slug']], ['sort_order' => $order]);
                $this->url($term, $row['path'], false);
                $maps[$taxonomy][$row['wp_id']] = $term->id;
            }
        }

        return $maps;
    }

    /** Point each live page URL at the record it presents; anything else stays a content page. */
    private function seedPages(array $pages, array $maps): void
    {
        foreach ($pages as $row) {
            $segments = array_values(array_filter(explode('/', $row['path'])));
            $record = $this->recordForPage($segments);

            if (! $record) {
                $record = Page::firstOrCreate(['wp_id' => $row['wp_id']], [
                    'title' => $row['title'],
                    'slug' => $row['slug'],
                    'is_published' => ! in_array($row['slug'], self::HIDDEN_PAGES, true),
                ]);
            }

            $this->url($record, $row['path']);
        }
    }

    /** Fills the home page's search text; anything already set in the admin is kept. */
    private function seedHomeSeo(): void
    {
        $home = UrlPath::firstWhere('path', '/')?->routable;

        foreach (self::HOME_SEO as $field => $value) {
            if ($home && ! $home->{$field}) {
                $home->update([$field => $value]);
            }
        }
    }

    private function recordForPage(array $segments): ?Model
    {
        [$first, $second, $third, $fourth] = array_pad($segments, 4, null);

        if ($first === 'germany' && $second === null) {
            return Country::firstOrCreate(['slug' => 'germany'], ['name' => 'Germany']);
        }

        if (count($segments) === 1) {
            return Country::firstWhere('slug', $first);
        }

        if ($first === 'regions') {
            $region = Region::firstWhere('slug', $second);
            if (! $region) {
                return null;
            }
            if ($third === null) {
                return $region;
            }
            // Some cities sit directly under their region.
            if ($fourth === null && ($city = City::firstWhere('slug', $third))) {
                return $city;
            }
            if ($third === 'tours' || $fourth === 'tours') {
                return null;
            }

            $slug = preg_replace('/-test$/', '', $third);
            // "netherland" is the previous site's URL spelling; the displayed name is corrected.
            $name = $slug === 'netherland' ? 'Netherlands' : Str::title(str_replace('-', ' ', $slug));
            $country = Country::firstOrCreate(['slug' => $slug], ['name' => $name]);
            $country->regions()->syncWithoutDetaching([$region->id]);

            if ($fourth === null) {
                return $country;
            }

            $city = City::firstOrCreate(['slug' => $fourth], ['name' => Str::title(str_replace('-', ' ', $fourth))]);
            if (! $city->country_id) {
                $city->update(['country_id' => $country->id]);
            }

            return $city;
        }

        foreach (self::TERM_TYPES as [$type, $folder]) {
            if ($folder === $first && count($segments) === 2) {
                // Landing pages use short slugs ("luxury"); terms use longer ones ("luxury-travel-style").
                $stem = self::TERM_ALIASES[$second] ?? rtrim(str_replace('-and-', '-', $second), 's');

                return Term::where('type', $type)->where('slug', 'like', $stem.'%')->first();
            }
        }

        return null;
    }

    private function seedPackages(array $packages, array $maps): void
    {
        foreach ($packages as $order => $row) {
            $route = $row['route'] ?? [];
            $package = Package::firstOrCreate(['wp_id' => $row['wp_id']], [
                'title' => $row['title'],
                'slug' => $row['slug'],
                'summary' => $row['summary'],
                'duration_days' => $row['duration_days'] ?? null,
                'start_city' => $route[0] ?? null,
                'end_city' => $route ? end($route) : null,
                'route' => $route,
                // some live pages say "From $0": treat as no price
                'price' => ($row['price'] ?? null) ?: null,
                'original_price' => ($row['original_price'] ?? null) ?: null,
                'description' => $row['description'] ?? null,
                'highlights' => $row['highlights'] ?? null,
                'overnights' => $row['overnights'] ?? null,
                'map' => $row['map'] ?? null,
                'includes' => $row['includes'] ?? null,
                'is_published' => true,
                'is_trending' => in_array($row['title'], self::TRENDING, true),
                'sort_order' => $order,
                'seo_title' => $row['seo_title'],
                'meta_description' => $row['meta_description'],
                'social_image' => $row['social_image'],
                'gallery' => $row['gallery'] ?? [],
            ]);

            $this->url($package, $row['path']);

            if (! $package->wasRecentlyCreated) {
                // Galleries and introductions were added after the first import.
                if ($package->gallery === null) {
                    $package->update(['gallery' => $row['gallery'] ?? []]);
                }
                if ($package->description === null && ($row['description'] ?? null)) {
                    $package->update(['description' => $row['description']]);
                }

                continue;
            }

            foreach ($row['itinerary'] ?? [] as $index => $day) {
                $package->itineraryDays()->create([
                    'day_number' => $day['day_number'],
                    'title' => Str::limit($day['title'], 250, ''),
                    'body' => $day['body'],
                    'images' => $day['images'],
                    'sort_order' => $index,
                ]);
            }

            $ids = fn (string $taxonomy) => array_values(array_filter(
                array_map(fn ($id) => $maps[$taxonomy][$id] ?? null, $row['terms'][$taxonomy] ?? [])
            ));

            $package->regions()->sync($ids('region'));
            $package->countries()->sync($ids('country'));
            $package->cities()->sync($ids('cities'));
            $package->terms()->sync(array_merge(...array_map($ids, array_keys(self::TERM_TYPES))));
        }
    }

    /** Page blocks copied from the previous site; edits made in the admin are kept. */
    private function seedPageContent(array $content): void
    {
        foreach ($content as $path => $blocks) {
            UrlPath::where('path', $path)->whereNull('sections')->get()->each->update(['sections' => $blocks]);
        }
    }

    /**
     * Adds the tours each page actually listed, which is more than the category tags give.
     * Runs once per record, so tours later removed in the admin stay removed.
     */
    private function seedListings(array $listings): void
    {
        if (Setting::get('listings_imported')) {
            return;
        }
        $packages = UrlPath::where('routable_type', (new Package)->getMorphClass())->pluck('routable_id', 'path');

        foreach (UrlPath::with('routable')->whereIn('path', array_keys($listings))->get() as $row) {
            if ($row->routable && method_exists($row->routable, 'packages')) {
                $ids = collect($listings[$row->path])->map(fn ($path) => $packages[$path] ?? null)->filter()->all();
                $relation = $row->routable->packages();
                if ($row->routable instanceof Country) {
                    // Listed here, but not tagged with this country.
                    $new = array_diff($ids, $relation->pluck('packages.id')->all());
                    $relation->syncWithoutDetaching(array_fill_keys($new, ['listed_only' => true]));

                    continue;
                }
                $relation->syncWithoutDetaching($ids);
            }
        }
        Setting::create(['key' => 'listings_imported', 'value' => now()->toDateString()]);
    }

    /** Remembers which tours each page showed, in what order. */
    private function seedListingOrder(array $listings): void
    {
        $packages = UrlPath::where('routable_type', (new Package)->getMorphClass())->pluck('routable_id', 'path');

        foreach (UrlPath::whereNull('listing')->whereIn('path', array_keys($listings))->get() as $row) {
            $ids = collect($listings[$row->path])->map(fn ($path) => $packages[$path] ?? null)->filter()->unique()->values();
            if ($ids->isNotEmpty()) {
                $row->update(['listing' => $ids->all()]);
            }
        }
    }

    private function seedPosts(array $posts): void
    {
        foreach ($posts as $row) {
            $post = Post::firstOrCreate(['wp_id' => $row['wp_id']], [
                'title' => $row['title'],
                'slug' => $row['slug'],
                'excerpt' => $row['excerpt'],
                'body' => $row['body'],
                'image' => $row['image'],
                'published_at' => $row['published_at'],
                // Some rail articles reuse old "iceland" addresses. A post with no text stays a draft.
                'is_published' => ! str_contains($row['slug'], 'iceland') || filled($row['body']),
                'seo_title' => $row['seo_title'],
            ]);
            $this->url($post, $row['path']);
        }
    }
}
