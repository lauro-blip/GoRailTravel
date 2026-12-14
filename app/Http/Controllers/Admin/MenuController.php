<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\MenuItem;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Region;
use App\Models\Term;
use App\Models\UrlPath;
use App\Services\ImageStore;
use App\Support\Activity;
use App\Support\MenuBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** Admin > Menus: a WordPress-style menu builder with mega menu settings. Open to admins and editors. */
class MenuController extends Controller
{
    /** The menus the website reads, with where they appear and how deep they may nest. */
    public const MENUS = [
        'primary' => ['Primary menu', 'Header, and the mobile menu', 4, true],
        'footer_quick' => ['Footer: Quick links', 'First footer column', 0, false],
        'footer_support' => ['Footer: Support', 'Second footer column', 0, false],
    ];

    public function index(Request $request): View
    {
        $key = array_key_exists((string) $request->query('menu'), self::MENUS) ? $request->query('menu') : 'primary';
        [$name, $where, $maxDepth, $mega] = self::MENUS[$key];

        return view('admin.menus', [
            'menus' => self::MENUS,
            'key' => $key,
            'name' => $name,
            'where' => $where,
            'maxDepth' => $maxDepth,
            'mega' => $mega,
            'items' => $this->flatten($key),
            'sources' => $this->sources(),
            'layouts' => MenuItem::LAYOUTS,
            'badgeColors' => MenuItem::BADGE_COLORS,
            'icons' => ['', 'compass', 'user', 'users', 'family', 'heart', 'diamond', 'briefcase', 'train', 'bus', 'route', 'pin', 'certificate', 'percent', 'headset', 'clipboard', 'calendar', 'clock'],
            'tab' => $request->query('tab') === 'locations' ? 'locations' : 'edit',
        ]);
    }

    public function update(Request $request, string $menu): RedirectResponse
    {
        abort_unless(isset(self::MENUS[$menu]), 404);
        [$name, , $maxDepth, $mega] = self::MENUS[$menu];

        $rows = json_decode((string) $request->input('payload'), true);
        if (! is_array($rows) || count($rows) > 600) {
            return back()->withErrors(['payload' => 'The menu could not be read. Reload the page and try again.']);
        }

        $url = '#^(/[^\s]*|https?://[^\s]+|mailto:[^\s]+|tel:[^\s]+|\#[^\s]*)$#i';
        $clean = [];
        $prevDepth = -1;
        foreach ($rows as $i => $row) {
            $row = array_map(fn ($v) => $v === '' ? null : $v, is_array($row) ? $row : []);
            $validator = validator($row, [
                'id' => ['nullable', 'integer'],
                'depth' => ['required', 'integer', 'min:0', 'max:'.$maxDepth],
                'label' => ['required', 'string', 'max:120'],
                'url' => ['nullable', 'string', 'max:500', 'regex:'.$url],
                'description' => ['nullable', 'string', 'max:255'],
                'image' => ['nullable', 'string', 'max:500', 'regex:#^(/|https://)#'],
                'icon' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'],
                'layout' => ['nullable', Rule::in(array_keys(MenuItem::LAYOUTS))],
                'content' => ['nullable', 'string', 'max:100000'],
                'builder' => ['nullable', 'array'],
                'panel_heading' => ['nullable', 'string', 'max:255'],
                'panel_accent' => ['nullable', 'string', 'max:255'],
                'panel_text' => ['nullable', 'string', 'max:500'],
                'panel_image' => ['nullable', 'string', 'max:500', 'regex:#^(/|https://)#'],
                'new_tab' => ['nullable', 'boolean'],
                'is_visible' => ['nullable', 'boolean'],
                'badge_text' => ['nullable', 'string', 'max:20'],
                'badge_color' => ['nullable', Rule::in(array_keys(MenuItem::BADGE_COLORS))],
                'mobile_display' => ['nullable', Rule::in(['list', 'content'])],
            ], [], ['label' => 'navigation label', 'url' => 'link', 'depth' => 'level']);
            if ($validator->fails()) {
                $label = trim((string) ($row['label'] ?? '')) ?: 'item '.($i + 1);

                return back()->withErrors(['payload' => 'Check "'.$label.'": '.$validator->errors()->first()]);
            }
            $r = $validator->validated();
            if ($r['depth'] > $prevDepth + 1 || ($i === 0 && $r['depth'] !== 0)) {
                return back()->withErrors(['payload' => 'An item is nested too deeply under "'.$r['label'].'".']);
            }
            $prevDepth = $r['depth'];
            $clean[] = $r;
        }

        DB::transaction(function () use ($menu, $mega, $clean, $name) {
            $existing = MenuItem::where('menu', $menu)->pluck('id')->all();
            $kept = [];
            $parents = [];

            foreach ($clean as $order => $r) {
                $top = $r['depth'] === 0 && $mega;
                $layout = $top ? ($r['layout'] ?? null) : null;
                $values = [
                    'menu' => $menu,
                    'parent_id' => $r['depth'] ? $parents[$r['depth'] - 1] : null,
                    'label' => trim($r['label']),
                    'url' => filled($r['url'] ?? null) ? trim($r['url']) : null,
                    'description' => $r['description'] ?? null,
                    'image' => $r['image'] ?? null,
                    'icon' => $r['icon'] ?? null,
                    'layout' => $layout,
                    'content' => $layout === 'custom' ? $this->cleanHtml((string) ($r['content'] ?? '')) : null,
                    'builder' => $layout === 'builder' ? MenuBuilder::clean($r['builder'] ?? []) : null,
                    'panel_heading' => $layout === 'cards' ? ($r['panel_heading'] ?? null) : null,
                    'panel_accent' => $layout === 'cards' ? ($r['panel_accent'] ?? null) : null,
                    'panel_text' => $layout === 'cards' ? ($r['panel_text'] ?? null) : null,
                    'panel_image' => $layout === 'cards' ? ($r['panel_image'] ?? null) : null,
                    'new_tab' => (bool) ($r['new_tab'] ?? false),
                    'is_visible' => (bool) ($r['is_visible'] ?? true),
                    'badge_text' => $r['depth'] === 0 ? ($r['badge_text'] ?? null) : null,
                    'badge_color' => $r['depth'] === 0 && filled($r['badge_text'] ?? null) ? ($r['badge_color'] ?? 'orange') : null,
                    'mobile_display' => in_array($layout, ['custom', 'builder'], true) && ($r['mobile_display'] ?? 'list') === 'content' ? 'content' : 'list',
                    'sort_order' => $order,
                ];
                $item = ($r['id'] ?? null) && in_array($r['id'], $existing, true) ? MenuItem::find($r['id']) : null;
                $item ? $item->update($values) : $item = MenuItem::create($values);
                $kept[] = $item->id;
                $parents[$r['depth']] = $item->id;
            }

            $gone = array_values(array_diff($existing, $kept));
            MenuItem::whereIn('id', $gone)->update(['parent_id' => null]);
            MenuItem::whereIn('id', $gone)->delete();

            Activity::log('website', 'updated', 'Saved the '.$name.' ('.count($clean).' items'.($gone ? ', '.count($gone).' removed' : '').')', $name, route('admin.menus.index', ['menu' => $menu]));
        });

        return redirect()->route('admin.menus.index', ['menu' => $menu])->with('status', 'Menu saved. It is live on the website now.');
    }

    /** Upload for a menu picture; returns the stored path. */
    public function image(Request $request, ImageStore $store): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192']]);
        try {
            $media = $store->store($request->file('file')->getContent(), $request->file('file')->getClientOriginalName());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['path' => '/storage/'.$media->path]);
    }

    /** One list in menu order, each item with its depth. */
    private function flatten(string $menu): array
    {
        $all = MenuItem::where('menu', $menu)->orderBy('sort_order')->get();
        $by = $all->groupBy(fn ($i) => $i->parent_id ?? 0);
        $out = [];
        $walk = function ($parent, int $depth) use (&$walk, &$out, $by) {
            foreach ($by->get($parent, collect()) as $item) {
                $out[] = [
                    'id' => $item->id, 'depth' => $depth, 'label' => $item->label, 'url' => (string) $item->url,
                    'description' => (string) $item->description, 'image' => (string) $item->image, 'icon' => (string) $item->icon,
                    'layout' => (string) $item->layout, 'content' => (string) $item->content, 'builder' => $item->builder ?: ['rows' => []],
                    'panel_heading' => (string) $item->panel_heading, 'panel_accent' => (string) $item->panel_accent,
                    'panel_text' => (string) $item->panel_text, 'panel_image' => (string) $item->panel_image,
                    'new_tab' => (bool) $item->new_tab, 'is_visible' => (bool) $item->is_visible,
                    'badge_text' => (string) $item->badge_text, 'badge_color' => (string) ($item->badge_color ?: 'orange'),
                    'mobile_display' => (string) ($item->mobile_display ?: 'list'),
                ];
                $walk($item->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $out;
    }

    /** Everything that has a public address, grouped for the "Add menu items" panel. */
    private function sources(): array
    {
        $groups = [
            'pages' => ['Pages', Page::class, 'title'],
            'packages' => ['Tour packages', Package::class, 'title'],
            'regions' => ['Regions', Region::class, 'name'],
            'countries' => ['Countries', Country::class, 'name'],
            'cities' => ['Cities', City::class, 'name'],
            'styles' => ['Travel styles and collections', Term::class, 'name'],
            'posts' => ['Blog posts', Post::class, 'title'],
        ];
        $byClass = array_flip(array_map(fn ($g) => $g[1], $groups));
        $out = collect($groups)->map(fn ($g) => ['label' => $g[0], 'items' => []])->all();

        UrlPath::with('routable')->where('is_canonical', true)->orderBy('path')->get()->each(function (UrlPath $row) use (&$out, $byClass, $groups) {
            $record = $row->routable;
            $key = $record ? ($byClass[$record::class] ?? null) : null;
            if ($key && $record->is_published) {
                $out[$key]['items'][] = ['label' => (string) $record->{$groups[$key][2]}, 'url' => $row->path] + ($key === 'packages' ? ['id' => $record->id] : []);
            }
        });
        foreach ($out as $key => $group) {
            usort($out[$key]['items'], fn ($a, $b) => strcasecmp($a['label'], $b['label']));
        }

        return $out;
    }

    /** Menu content is edited by staff, but scripts and inline handlers never belong in a menu. */
    private function cleanHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed|form)\b.*?</\1\s*>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|style|iframe|object|embed|form)\b[^>]*>#i', '', $html) ?? '';
        $html = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html) ?? '';

        return preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1=$2#$2', $html) ?? '';
    }
}
