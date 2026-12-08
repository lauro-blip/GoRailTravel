<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Country;
use App\Models\Faq;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Region;
use App\Models\Term;
use App\Models\Testimonial;
use App\Models\UrlPath;
use App\Support\Img;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class ContentController extends Controller
{
    /** Content pages with their own layout, by page slug. */
    private const SPECIAL = [
        'blogs' => 'pages.blogs',
        'contact-us' => 'pages.contact',
        'thank-you' => 'pages.thank-you',
        'testimonial' => 'pages.testimonials',
        'guest-reviews-ratings' => 'pages.testimonials',
        // The previous FAQ page held filler text and another business's answers, so it is not copied.
        'faqs' => 'pages.faqs',
    ];

    /** Pages that are for reading, without an enquiry form underneath. */
    private const NO_FORM = ['terms-and-condition', 'terms-and-conditions', 'privacy-policy'];

    /** Resolves any public URL to its record. */
    public function __invoke(Request $request): Response
    {
        $path = '/'.trim($request->getPathInfo(), '/');
        $path = $path === '/' ? '/' : $path.'/';

        if ($redirect = Redirect::firstWhere('from_path', $path)) {
            // away() keeps the trailing slash; redirect() would strip it and cause a second hop.
            return redirect()->away($redirect->to_path, $redirect->status);
        }

        abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);

        $row = UrlPath::with('routable.urlPaths')->firstWhere('path', $path);
        $record = $row?->routable;

        abort_if(! $record || ! $record->is_published, 404);

        if ($record instanceof Page && $record->template === 'home') {
            return response(app(HomeController::class)($record));
        }

        // A second address without its own copy borrows the main one's.
        $blocks = $row->sections ?: ($record->urlPaths->first(fn ($p) => filled($p->sections))?->sections ?? []);
        $data = ['path' => $path, 'seo' => Seo::for($record, $row, $blocks), 'context' => $this->context($record)];

        return match (true) {
            $record instanceof Package => $this->package($record, $data),
            $record instanceof Post => response()->view('pages.article', $data + ['post' => $record]),
            default => $this->landing($request, $record, $blocks, $data),
        };
    }

    private function context(Model $record): array
    {
        return match (true) {
            $record instanceof Package => ['package_id' => $record->id],
            $record instanceof Country => ['country_id' => $record->id, 'countries' => $record->name],
            $record instanceof City => ['city_id' => $record->id, 'country_id' => $record->country_id, 'destinations' => $record->name],
            $record instanceof Region => ['region_id' => $record->id],
            $record instanceof Term && $record->type === 'travel-style' => ['travel_style' => $record->name],
            default => [],
        };
    }

    private function package(Package $package, array $data): Response
    {
        $package->load('itineraryDays', 'countries');
        $countries = $package->countries->modelKeys();

        return response()->view('pages.package', $data + [
            'package' => $package,
            'offer' => Offer::visible()->latest()->first(),
            'testimonials' => Testimonial::visible()->orderBy('sort_order')->take(3)->get(),
            'related' => Package::published()->whereKeyNot($package->id)
                ->when($countries, fn ($q) => $q->whereHas('countries', fn ($c) => $c->whereKey($countries)))
                ->with('urlPaths')->orderBy('sort_order')->take(3)->get(),
        ]);
    }

    private function landing(Request $request, Model $record, array $blocks, array $data): Response
    {
        $slug = $record instanceof Page ? $record->slug : null;
        $name = $record->title ?? $record->name;

        $data += [
            'record' => $record,
            'blocks' => array_values(array_slice($blocks, 1)),
            'hero' => $blocks[0] ?? [],
            'fallback' => $name,
            'fallbackImage' => Img::url($record->hero_image ?? null),
            'intro' => $record->intro ?? null,
            'formType' => match (true) {
                $record instanceof Term && $record->type === 'travel-style' => 'style',
                $record instanceof Page => 'quote',
                default => 'destination',
            },
            'showForm' => ! in_array($slug, self::NO_FORM, true),
            'packages' => $this->packages($request, $record, $data['path']),
            'children' => $blocks && collect($blocks)->pluck('cards')->filter()->isNotEmpty() ? collect() : $this->children($record),
        ];

        // Legal and other text-only pages have no hero picture: everything belongs in the body.
        if (in_array($slug, self::NO_FORM, true)) {
            $data['blocks'] = $blocks;
            $data['hero'] = ['title' => $name];
        }

        if ($slug === 'thank-you') {
            $data['seo']['noindex'] = true;
        }

        $data += match (self::SPECIAL[$slug] ?? null) {
            'pages.blogs' => ['posts' => Post::published()->with('urlPaths')->latest('published_at')->get()],
            'pages.testimonials' => ['testimonials' => Testimonial::visible()->orderBy('sort_order')->get()],
            'pages.faqs' => ['faqs' => Faq::published()->whereNull('faqable_id')->orderBy('sort_order')->get()],
            default => [],
        };

        return response()->view(self::SPECIAL[$slug] ?? 'pages.landing', $data);
    }

    private function packages(Request $request, Model $record, string $path): ?LengthAwarePaginator
    {
        if (! method_exists($record, 'packages') || ! $record->packages()->published()->exists()) {
            return null;
        }

        $query = $record->packages()->published()->with('urlPaths');

        match ($request->query('days')) {
            'short' => $query->where('duration_days', '<=', 7),
            'medium' => $query->whereBetween('duration_days', [8, 11]),
            'long' => $query->where('duration_days', '>=', 12),
            default => null,
        };
        if (in_array($request->query('budget'), ['2000', '4000', '6000'], true)) {
            $query->where('price', '<=', (int) $request->query('budget'));
        }
        match ($request->query('sort')) {
            'price' => $query->orderByRaw('price is null')->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'duration' => $query->orderByRaw('duration_days is null')->orderBy('duration_days'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        return $query->paginate(6, ['packages.*'], 'pg')
            ->withPath($path)
            ->appends(array_filter($request->only('days', 'budget', 'sort'), 'is_string'));
    }

    /** Places one level below this record, for pages whose copy has no destination tiles. */
    private function children(Model $record): Collection
    {
        $query = match (true) {
            $record instanceof Region => $record->countries(),
            $record instanceof Country => $record->cities(),
            default => null,
        };

        return $query
            ? $query->published()->with('urlPaths')->orderBy('name')->get()->filter(fn ($child) => $child->path())->values()->toBase()
            : collect();
    }
}
