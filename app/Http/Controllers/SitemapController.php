<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\UrlPath;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = UrlPath::with('routable')->orderBy('path')->get()
            ->filter(fn (UrlPath $row) => $row->routable?->is_published
                && ! ($row->routable instanceof Page && $row->routable->slug === 'thank-you'))
            // One address per record unless it really has several pages.
            ->groupBy(fn (UrlPath $row) => $row->routable_type.':'.$row->routable_id)
            ->flatMap(fn ($rows) => $rows->where('is_canonical', true)->isNotEmpty() ? $rows->where('is_canonical', true) : $rows->take(1));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $row) {
            $xml .= '<url><loc>'.e(url('/').$row->path).'</loc><lastmod>'.$row->routable->updated_at?->toDateString().'</lastmod></url>'."\n";
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = config('site.allow_indexing')
            ? ['User-agent: *', 'Disallow: /admin', '', 'Sitemap: '.url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
