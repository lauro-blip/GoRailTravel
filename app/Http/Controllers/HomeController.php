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
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Page $page): View
    {
        return view('home.index', [
            'page' => $page,
            'content' => $page->sections ?? [],
            'claims' => Claim::visible()->get()->toBase()->keyBy('key'),
            'countries' => Country::published()->where('is_featured', true)->orderBy('sort_order')->with('urlPaths')->get(),
            'offer' => Offer::visible()->latest()->first(),
            'trending' => Package::published()->where('is_trending', true)->orderBy('sort_order')->with('urlPaths')->take(9)->get(),
            'testimonials' => Testimonial::visible()->orderBy('sort_order')->get(),
            'partners' => Partner::published()->orderBy('sort_order')->get(),
            'gallery' => GalleryItem::published()->orderBy('sort_order')->get(),
            'posts' => Post::where('is_published', true)->whereNotNull('excerpt')->latest('published_at')->with('urlPaths')->take(6)->get(),
        ]);
    }
}
