<?php

namespace App\Support;

use App\Models;

/**
 * What the admin can edit. Each field is [type, label, extra].
 * Types: text, textarea, html, number, money, datetime, checkbox, select, image, lines, json, verified, relation.
 */
class AdminResources
{
    public static function all(): array
    {
        $seo = [
            'seo_title' => ['text', 'SEO title'],
            'meta_description' => ['textarea', 'Meta description'],
            'social_image' => ['image', 'Social sharing image'],
        ];
        $published = ['is_published' => ['checkbox', 'Published'], 'sort_order' => ['number', 'Order']];
        $listing = [
            'name' => ['text', 'Name', 'required'],
            'slug' => ['text', 'Slug', 'required'],
            'tagline' => ['text', 'Tagline'],
            'intro' => ['textarea', 'Introduction'],
            'hero_image' => ['image', 'Hero image'],
            'is_featured' => ['checkbox', 'Featured'],
        ] + $published + $seo;

        return [
            'packages' => [
                'model' => Models\Package::class, 'label' => 'Packages', 'title' => 'title', 'url' => '/package/',
                'columns' => ['duration_days' => 'Days', 'price' => 'Price'],
                'toggles' => ['is_published' => 'Published', 'is_featured' => 'Featured', 'is_trending' => 'Trending', 'is_special_offer' => 'Offer'],
                'groups' => [
                    'Overview' => ['title', 'slug', 'summary', 'description'],
                    'Trip facts' => ['duration_days', 'nights', 'start_city', 'end_city', 'route', 'train_class', 'meals'],
                    'Pricing and proof' => ['price', 'original_price', 'currency', 'discount_verified_at', 'review_count', 'booked_count', 'counts_verified_at'],
                    'Tour content' => ['highlights', 'overnights', 'includes', 'excludes', 'train_details', 'map'],
                    'Gallery' => ['gallery'],
                ],
                'fields' => [
                    'title' => ['text', 'Title', 'required'],
                    'slug' => ['text', 'Slug', 'required'],
                    'summary' => ['textarea', 'Summary'],
                    'description' => ['html', 'Description'],
                    'duration_days' => ['number', 'Duration (days)'],
                    'nights' => ['number', 'Nights'],
                    'start_city' => ['text', 'Start city'],
                    'end_city' => ['text', 'End city'],
                    'route' => ['lines', 'Route stops (one per line)'],
                    'price' => ['money', 'Price per person'],
                    'original_price' => ['money', 'Original price'],
                    'currency' => ['text', 'Currency', 'required'],
                    'discount_verified_at' => ['verified', 'The discount is verified (shows the original price)'],
                    'review_count' => ['number', 'Review count'],
                    'booked_count' => ['number', 'Booked count'],
                    'counts_verified_at' => ['verified', 'Review and booking counts are verified'],
                    'gallery' => ['lines', 'Gallery image paths (one per line)'],
                    'highlights' => ['html', 'Tour highlights'],
                    'overnights' => ['html', 'Overnights'],
                    'map' => ['html', 'Map'],
                    'includes' => ['html', 'Package includes'],
                    'excludes' => ['html', 'Not included'],
                    'train_details' => ['html', 'Train details'],
                    'train_class' => ['text', 'Train class'],
                    'meals' => ['textarea', 'Meals'],
                    'countries' => ['relation', 'Countries', 'name'],
                    'cities' => ['relation', 'Cities', 'name'],
                    'regions' => ['relation', 'Regions', 'name'],
                    'terms' => ['relation', 'Styles, collections and trains', 'name'],
                    'is_featured' => ['checkbox', 'Featured'],
                    'is_trending' => ['checkbox', 'Trending'],
                    'is_special_offer' => ['checkbox', 'Special offer'],
                ] + $published + $seo,
            ],
            'regions' => ['model' => Models\Region::class, 'label' => 'Regions', 'title' => 'name', 'url' => '/regions/', 'toggles' => ['is_published' => 'Published', 'is_featured' => 'Featured'], 'fields' => $listing],
            'countries' => ['model' => Models\Country::class, 'label' => 'Countries', 'title' => 'name', 'url' => '/', 'toggles' => ['is_published' => 'Published', 'is_featured' => 'Featured'], 'fields' => $listing + [
                'popular_cities' => ['lines', 'Popular cities (one per line)'],
                'best_season' => ['text', 'Best season'],
                'rail_routes' => ['textarea', 'Rail routes'],
                'regions' => ['relation', 'Regions', 'name'],
            ]],
            'cities' => ['model' => Models\City::class, 'label' => 'Cities', 'title' => 'name', 'url' => '/cities/', 'toggles' => ['is_published' => 'Published'], 'fields' => $listing + [
                'country_id' => ['select', 'Country', fn () => Models\Country::orderBy('name')->pluck('name', 'id')->all()],
            ]],
            'styles' => ['model' => Models\Term::class, 'label' => 'Styles & experiences', 'title' => 'name', 'url' => '/travel-style/', 'columns' => ['type' => 'Type'], 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'type' => ['select', 'Type', fn () => Models\Term::TYPES],
            ] + $listing],
            'pages' => ['model' => Models\Page::class, 'label' => 'Pages', 'title' => 'title', 'url' => '/', 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'title' => ['text', 'Title', 'required'],
                'slug' => ['text', 'Slug', 'required'],
                'sections' => ['json', 'Homepage sections (JSON; used by the home page only)'],
                'packages' => ['relation', 'Tours listed on this page', 'title'],
                'is_published' => ['checkbox', 'Published'],
            ] + $seo],
            'posts' => ['model' => Models\Post::class, 'label' => 'Blog', 'title' => 'title', 'url' => '/', 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'title' => ['text', 'Title', 'required'],
                'slug' => ['text', 'Slug', 'required'],
                'excerpt' => ['textarea', 'Excerpt'],
                'body' => ['html', 'Body'],
                'image' => ['image', 'Image'],
                'published_at' => ['datetime', 'Publish date'],
                'is_published' => ['checkbox', 'Published'],
                'seo_title' => ['text', 'SEO title'],
                'meta_description' => ['textarea', 'Meta description'],
            ]],
            'offers' => ['model' => Models\Offer::class, 'label' => 'Offers', 'title' => 'title', 'toggles' => ['is_active' => 'Active'], 'fields' => [
                'title' => ['text', 'Title', 'required'],
                'description' => ['textarea', 'Description'],
                'discount_label' => ['text', 'Discount label'],
                'package_id' => ['select', 'Package', fn () => Models\Package::orderBy('title')->pluck('title', 'id')->all()],
                'starts_at' => ['datetime', 'Starts'],
                'ends_at' => ['datetime', 'Ends'],
                'cta_label' => ['text', 'Button label'],
                'image' => ['image', 'Image'],
                'is_active' => ['checkbox', 'Active'],
                'verified_at' => ['verified', 'The offer is genuine and verified (required to show it)'],
            ]],
            'testimonials' => ['model' => Models\Testimonial::class, 'label' => 'Testimonials', 'title' => 'author', 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'author' => ['text', 'Author', 'required'],
                'review_date' => ['text', 'Review date'],
                'rating' => ['number', 'Rating (1-5)'],
                'body' => ['textarea', 'Review', 'required'],
                'source' => ['text', 'Source'],
                'source_url' => ['text', 'Source link'],
                'verified_at' => ['verified', 'This review is genuine and verified (required to show it)'],
            ] + $published],
            'claims' => ['model' => Models\Claim::class, 'label' => 'Statistics', 'title' => 'label', 'columns' => ['value' => 'Value'], 'fields' => [
                'key' => ['text', 'Key', 'required'],
                'value' => ['text', 'Value', 'required'],
                'label' => ['text', 'Label', 'required'],
                'verified_at' => ['verified', 'This figure is verified (required to show it)'],
                'sort_order' => ['number', 'Order'],
            ]],
            'faqs' => ['model' => Models\Faq::class, 'label' => 'FAQs', 'title' => 'question', 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'question' => ['text', 'Question', 'required'],
                'answer' => ['textarea', 'Answer', 'required'],
            ] + $published],
            'partners' => ['model' => Models\Partner::class, 'label' => 'Partners', 'title' => 'title', 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'title' => ['text', 'Name', 'required'], 'image' => ['image', 'Logo'], 'url' => ['text', 'Link'],
            ] + $published],
            'gallery' => ['model' => Models\GalleryItem::class, 'label' => 'Gallery', 'title' => 'title', 'toggles' => ['is_published' => 'Published'], 'fields' => [
                'title' => ['text', 'Caption', 'required'], 'image' => ['image', 'Image'], 'url' => ['text', 'Link'],
            ] + $published],
            'menus' => ['model' => Models\MenuItem::class, 'label' => 'Menus', 'title' => 'label', 'columns' => ['menu' => 'Menu', 'url' => 'Link'], 'fields' => [
                'menu' => ['text', 'Menu', 'required'],
                'parent_id' => ['select', 'Parent item', fn () => Models\MenuItem::orderBy('menu')->orderBy('label')->get()->mapWithKeys(fn ($i) => [$i->id => "{$i->menu}: {$i->label} #{$i->id}"])->all()],
                'label' => ['text', 'Label', 'required'],
                'description' => ['text', 'Description'],
                'url' => ['text', 'Link'],
                'image' => ['image', 'Image'],
                'icon' => ['text', 'Icon'],
                'sort_order' => ['number', 'Order'],
            ]],
            'redirects' => ['model' => Models\Redirect::class, 'label' => 'Redirects', 'title' => 'from_path', 'columns' => ['to_path' => 'To'], 'fields' => [
                'from_path' => ['text', 'From (e.g. /old-page/)', 'required'],
                'to_path' => ['text', 'To', 'required'],
                'status' => ['select', 'Type', fn () => [301 => 'Permanent (301)', 302 => 'Temporary (302)']],
            ]],
        ];
    }

    public static function get(string $key): array
    {
        return self::all()[$key] ?? abort(404);
    }
}
