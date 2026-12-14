<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Country;
use App\Models\GalleryItem;
use App\Models\Offer;
use App\Models\Package;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Testimonial;
use App\Support\SiteCache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Page $page): View
    {
        // Trending tours first, then the rest, six to a page. Page links work without JavaScript; with it they load in place.
        $pageNumber = max(1, (int) request('trending_page', 1));
        $trending = SiteCache::remember('home.trending.'.$pageNumber, fn () => Package::published()->with(['urlPaths', 'countries'])
            ->orderByDesc('is_trending')->orderBy('sort_order')->orderBy('id')
            ->paginate(6, ['*'], 'trending_page')->withPath('/'), 300);

        if (request()->boolean('fragment')) {
            return view('home.trending-list', ['trending' => $trending]);
        }

        $data = SiteCache::remember('home.data', fn () => [
            'claims' => Claim::visible()->get()->toBase()->keyBy('key'),
            'countries' => Country::published()->where('is_featured', true)->orderBy('sort_order')->with(['urlPaths', 'regions'])->get(),
            'offer' => Offer::visible()->latest()->first(),
            'testimonials' => Testimonial::visible()->orderBy('sort_order')->get(),
            'partners' => Partner::published()->orderBy('sort_order')->get(),
            'gallery' => GalleryItem::published()->orderBy('sort_order')->get(),
            'posts' => Post::where('is_published', true)->whereNotNull('excerpt')->latest('published_at')->with('urlPaths')->take(6)->get(),
        ], 300);

        return view('home.index', $data + [
            'page' => $page,
            'content' => $page->sections ?? [],
            'trending' => $trending,
        ]);
    }
}
