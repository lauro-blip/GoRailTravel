<?php

namespace App\Support;

use App\Models\Package;
use App\Models\Post;
use App\Models\Setting;
use App\Models\UrlPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Title, description, canonical address and structured data for a content page. */
class Seo
{
    public static function for(Model $record, UrlPath $row, array $blocks): array
    {
        $name = $record->title ?? $record->name;
        $brand = Setting::get('brand_name', config('app.name'));
        $description = $record->meta_description
            ?: ($record->summary ?? $record->excerpt ?? $record->intro ?? null)
            ?: strip_tags((string) ($blocks[0]['html'] ?? ''));

        // An address kept only for old links points search engines at the main one.
        $main = $row->is_canonical ? $row->path : ($record->urlPaths->firstWhere('is_canonical', true)?->path ?? $row->path);
        $canonical = url('/').$main;

        $seo = [
            'title' => $record->seo_title ?: "{$name} | {$brand}",
            'description' => $description ? Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode($description))), 155) : null,
            'canonical' => $canonical,
            'image' => Img::url($record->social_image ?? null) ?? Img::url($record->image ?? $blocks[0]['bg'] ?? null),
            'jsonld' => [self::breadcrumbs($row->path, $name)],
        ];

        $faqs = collect($blocks)->pluck('faqs')->filter()->flatten(1);
        if ($faqs->isNotEmpty()) {
            $seo['jsonld'][] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($faq) => [
                '@type' => 'Question', 'name' => $faq['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($faq['a']))],
            ])->all()];
        }

        if ($record instanceof Package) {
            $seo['jsonld'][] = array_filter([
                '@context' => 'https://schema.org', '@type' => 'TouristTrip', 'name' => $name,
                'description' => $seo['description'], 'url' => $canonical,
                'image' => $seo['image'] ? url($seo['image']) : null,
                'offers' => $record->price ? ['@type' => 'Offer', 'price' => (string) $record->price, 'priceCurrency' => $record->currency ?: 'USD', 'url' => $canonical] : null,
            ]);
        }
        if ($record instanceof Post) {
            $seo['jsonld'][] = array_filter(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $name, 'datePublished' => $record->published_at?->toIso8601String()]);
        }

        return $seo;
    }

    private static function breadcrumbs(string $path, string $name): array
    {
        $parents = [];
        $walk = '/';
        $segments = array_values(array_filter(explode('/', $path)));
        foreach (array_slice($segments, 0, -1) as $segment) {
            $walk .= $segment.'/';
            $parents[$walk] = Str::headline($segment);
        }
        $known = UrlPath::whereIn('path', array_keys($parents))->pluck('path')->all();

        $items = [['Home', url('/').'/']];
        foreach ($parents as $parent => $label) {
            if (in_array($parent, $known, true)) {
                $items[] = [$label, url('/').$parent];
            }
        }
        $items[] = [$name, url('/').$path];

        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(
            fn ($item, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $item[0], 'item' => $item[1]], $items, array_keys($items)
        )];
    }
}
