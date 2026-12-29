<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Old WordPress addresses that still answer on the previous site, sent to their new home.
 * Existing rows are left alone, so anything edited in the admin is kept.
 */
return new class extends Migration
{
    private const TRAINS = [
        'bernina-express', 'cinque-terre-express', 'flam-railway', 'glacier-express', 'goldenpass-express', 'inlandsbanan',
        'jacobite-steam-train', 'little-yellow-train', 'rheingold', 'royal-scotsman', 'semmering-railway',
        'transcantabrico-gran-lujo', 'venice-simplon-orient-express', 'west-highland-line',
    ];

    public function up(): void
    {
        $redirects = [
            '/package-rail/ultimate-train-tour-of-scotland/' => '/package/ultimate-train-tour-of-scotland/',
            '/famous-train-list/' => '/famous-train/',
            '/author/admin/' => '/blogs/',
            '/author/dg-lauro/' => '/blogs/',
            '/category/blog-theme/' => '/blogs/',
            '/category/top-deals/' => '/blogs/',
            '/category/uncategorized/' => '/blogs/',
            '/map_country/switzerland/' => '/country/switzerland/',
            '/map_famous_train/glacier-express/' => '/famous-train/glacier-express/',
            '/map_rails/luxury-glacier-express/' => '/famous-train/glacier-express/',
            '/map_travel_style/luxury/' => '/travel-style/luxury/',
        ];
        foreach (self::TRAINS as $slug) {
            $redirects["/famous-train-list/{$slug}/"] = "/famous-train/{$slug}/";
        }

        foreach ($redirects as $from => $to) {
            // A real page always wins over a redirect.
            if (DB::table('url_paths')->where('path', $from)->exists() || DB::table('redirects')->where('from_path', $from)->exists()) {
                continue;
            }
            DB::table('redirects')->insert(['from_path' => $from, 'to_path' => $to, 'status' => 301, 'created_at' => now(), 'updated_at' => now()]);
        }

        // The previous menu listed the Jacobite beside the three Swiss trains.
        $parent = DB::table('menu_items')->where('menu', 'primary')->where('label', 'Popular Trains')->value('id');
        if ($parent && ! DB::table('menu_items')->where('parent_id', $parent)->where('url', '/famous-train/jacobite-steam-train/')->exists()) {
            DB::table('menu_items')->insert([
                'menu' => 'primary', 'parent_id' => $parent, 'label' => 'Jacobite Steam Train',
                'description' => 'Iconic Scottish steam journey', 'url' => '/famous-train/jacobite-steam-train/',
                'image' => '/images/site/menu/train-3.webp', 'is_visible' => 1,
                'sort_order' => (int) DB::table('menu_items')->where('parent_id', $parent)->max('sort_order') + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('redirects')->where(fn ($q) => $q->where('from_path', 'like', '/famous-train-list/%')
            ->orWhereIn('from_path', ['/package-rail/ultimate-train-tour-of-scotland/', '/author/admin/', '/author/dg-lauro/',
                '/category/blog-theme/', '/category/top-deals/', '/category/uncategorized/', '/map_country/switzerland/',
                '/map_famous_train/glacier-express/', '/map_rails/luxury-glacier-express/', '/map_travel_style/luxury/']))->delete();
        DB::table('menu_items')->where('url', '/famous-train/jacobite-steam-train/')->where('menu', 'primary')->delete();
    }
};
