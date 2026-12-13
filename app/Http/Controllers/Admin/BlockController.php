<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UrlPath;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The page blocks shown at one address: headings, text, cards and questions. */
class BlockController extends Controller
{
    public function edit(UrlPath $urlPath): View
    {
        return view('admin.blocks', ['row' => $urlPath, 'blocks' => $urlPath->sections ?? []]);
    }

    public function update(Request $request, UrlPath $urlPath): RedirectResponse
    {
        $input = $request->validate([
            'blocks' => ['array', 'max:40'],
            'blocks.*.*' => ['nullable'],
        ])['blocks'] ?? [];

        $old = $urlPath->sections ?? [];
        $blocks = [];

        foreach ($input as $index => $block) {
            if (! empty($block['remove'])) {
                continue;
            }
            // Parts without a field here (extra images, button labels) are carried over.
            $new = $old[$index] ?? [];
            foreach (['eyebrow', 'title', 'subtitle', 'html', 'bg'] as $key) {
                $new[$key] = trim((string) ($block[$key] ?? ''));
            }
            $new['bullets'] = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($block['bullets'] ?? '')))));
            $new['cards'] = array_values(array_filter($block['cards'] ?? [], fn ($c) => filled($c['title'] ?? null)));
            $new['faqs'] = array_values(array_filter($block['faqs'] ?? [], fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null)));
            if ($new = array_filter($new)) {
                $blocks[] = $new;
            }
        }

        $urlPath->update(['sections' => $blocks]);
        Activity::log('content', 'updated', 'Edited the page content of '.$urlPath->path.' ('.count($old).' → '.count($blocks).' blocks)', $urlPath->path, route('admin.blocks.edit', $urlPath));

        return back()->with('status', 'Page content saved.');
    }
}
