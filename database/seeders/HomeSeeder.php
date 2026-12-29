<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\GalleryItem;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\UrlPath;
use Illuminate\Database\Seeder;

/**
 * Menus, homepage content and the images copied from the previous site.
 * Safe to run again: it only fills what is still empty.
 */
class HomeSeeder extends Seeder
{
    private const PARTNERS = [
        'Go Irish Tours', 'Stagit.ie', 'Henit.ie', 'DreamTrips Scotland', 'Go Scottish Tours',
        'Go Iceland Tours', 'Go Euro Golf', 'Go New Zealand Tours', 'Go Asian Tours', 'Go Italy Tours',
    ];

    /** Copied from the previous site. Hidden until each is confirmed genuine. */
    private const TESTIMONIALS = [
        ['Sarah B.', 'September 2024', 'GoRailTravel made our dream trip through Ireland and Scotland effortless. Every detail was perfect.'],
        ['Linda M.', 'June 2024', 'The England and Wales rail travel was beautifully organised. Zero stress, just incredible scenery and comfort throughout.'],
        ['Michael H.', 'December 2023', 'From Dublin to Edinburgh, the views were breathtaking and everything ran smoothly. Loved every minute.'],
        ['James P.', 'February 2024', 'Brilliant experience! We saw so much without ever feeling rushed. The team really knows how to plan.'],
        ['Emily R.', 'August 2024', 'Perfect for our anniversary trip. Smooth travel, gorgeous stops, and fantastic service. Already planning our next tour.'],
    ];

    public function run(): void
    {
        $media = $this->data('site_media');

        // The previous menu linked to these; they returned 404 there.
        foreach (['central-europe/poland', 'scandinavia/finland', 'scandinavia/sweden'] as $path) {
            Redirect::firstOrCreate(['from_path' => "/regions/{$path}-test/"], ['to_path' => "/regions/{$path}/"]);
        }

        Setting::firstOrCreate(['key' => 'logo'], ['value' => $media['logo']]);

        foreach ($this->data('menus') as $menu => $items) {
            if (! MenuItem::where('menu', $menu)->exists()) {
                $this->menu($menu, $items);
            }
        }
        \App\Support\DestinationsMenu::rebuild();

        $home = UrlPath::with('routable')->firstWhere('path', '/')?->routable;
        if ($home && ! $home->sections) {
            $home->forceFill(['template' => 'home', 'sections' => $this->data('home'), 'is_published' => true])->save();
        }

        foreach ($media['countries'] as $slug => $image) {
            Country::where('slug', $slug)->whereNull('hero_image')->update(['hero_image' => $image]);
        }
        foreach ($media['packages'] as $slug => $image) {
            Package::where('slug', $slug)->where(fn ($q) => $q->whereNull('social_image')->orWhere('social_image', 'like', 'http%'))
                ->update(['social_image' => $image]);
        }
        foreach ($media['posts'] as $slug => $image) {
            Post::where('slug', $slug)->where('image', 'like', 'http%')->update(['image' => $image]);
        }

        foreach ($media['gallery'] as $order => $item) {
            GalleryItem::firstOrCreate(['title' => $item['title']], ['image' => $item['image'], 'sort_order' => $order]);
        }
        foreach ($media['partners'] as $order => $item) {
            Partner::firstOrCreate(['title' => self::PARTNERS[$order]], ['image' => $item['image'], 'sort_order' => $order]);
        }
        foreach (self::TESTIMONIALS as $order => [$author, $date, $body]) {
            Testimonial::firstOrCreate(['author' => $author], ['review_date' => $date, 'body' => $body, 'sort_order' => $order]);
        }

        // Expired on the previous site (Summer 2026); kept inactive for the admin to replace.
        Offer::firstOrCreate(['title' => 'Special offers for all travelers'], [
            'description' => 'To save up to $1,000, reserve your Summer 2026 rail travel by December 27. The tracks are calling—start planning your train getaway today!',
            'discount_label' => '$1,000',
            'cta_label' => 'Get Offers Now!',
            'image' => $this->data('home')['offer_image'],
        ]);
    }

    private function menu(string $menu, array $items, ?int $parent = null): void
    {
        foreach ($items as $order => $item) {
            // The top-level mega menu layout was kept in "icon" in the imported data.
            $layout = ! $parent && in_array($item['icon'] ?? null, ['destinations', 'columns', 'cards'], true) ? $item['icon'] : null;
            $row = MenuItem::create([
                'menu' => $menu,
                'parent_id' => $parent,
                'label' => $item['label'],
                'url' => $item['url'] ?? null,
                'description' => $item['description'] ?? null,
                'image' => $item['image'] ?? null,
                'icon' => $layout ? null : ($item['icon'] ?? null),
                'layout' => $layout,
                'panel_heading' => $layout === 'cards' ? 'Extraordinary Rail journeys.' : null,
                'panel_accent' => $layout === 'cards' ? 'Unforgettable Rail experiences.' : null,
                'panel_text' => $layout === 'cards' ? 'Curated Rail adventures to the world’s most breathtaking Rail destinations.' : null,
                'panel_image' => $layout === 'cards' && $item['label'] === 'Travel Style' ? '/images/site/menu/style-panel.webp' : null,
                'sort_order' => $order,
            ]);
            $this->menu($menu, $item['children'] ?? [], $row->id);
        }
    }

    private function data(string $name): array
    {
        return json_decode(file_get_contents(database_path("data/{$name}.json")), true, 512, JSON_THROW_ON_ERROR);
    }
}
