<?php

namespace App\Support;

/**
 * The mega menu "page builder": rows of columns holding widgets, stored as JSON on a menu item.
 * Everything saved is rebuilt from this whitelist, so nothing unexpected can reach the public site.
 */
class MenuBuilder
{
    public const WIDGETS = ['heading', 'text', 'image', 'button', 'links', 'card', 'promo', 'tours', 'divider', 'spacer'];

    private const MAX_ROWS = 6;
    private const MAX_COLS = 6;
    private const MAX_WIDGETS = 12;

    public static function clean(mixed $input): array
    {
        $rows = [];
        foreach (array_slice(is_array($input['rows'] ?? null) ? $input['rows'] : [], 0, self::MAX_ROWS) as $row) {
            $cols = [];
            foreach (array_slice(is_array($row['cols'] ?? null) ? $row['cols'] : [], 0, self::MAX_COLS) as $col) {
                $widgets = [];
                foreach (array_slice(is_array($col['widgets'] ?? null) ? $col['widgets'] : [], 0, self::MAX_WIDGETS) as $w) {
                    if ($clean = self::widget(is_array($w) ? $w : [])) {
                        $widgets[] = $clean;
                    }
                }
                $cols[] = ['span' => max(1, min(12, (int) ($col['span'] ?? 12))), 'widgets' => $widgets];
            }
            if ($cols) {
                if (array_sum(array_column($cols, 'span')) !== 12) {
                    $each = intdiv(12, count($cols));
                    foreach ($cols as $i => $c) {
                        $cols[$i]['span'] = $each + ($i === 0 ? 12 - $each * count($cols) : 0);
                    }
                }
                $rows[] = ['cols' => $cols];
            }
        }

        return ['rows' => $rows];
    }

    private static function widget(array $w): ?array
    {
        $type = $w['type'] ?? null;
        if (! in_array($type, self::WIDGETS, true)) {
            return null;
        }
        $s = fn (string $k, int $max = 200) => mb_substr(trim(strip_tags((string) ($w[$k] ?? ''))), 0, $max);
        $one = fn (string $k, array $allowed, string $default) => in_array($w[$k] ?? null, $allowed, true) ? $w[$k] : $default;
        $url = fn (string $k = 'url') => self::url($w[$k] ?? null);
        $img = fn (string $k = 'src') => self::image($w[$k] ?? null);

        return match ($type) {
            'heading' => ['type' => $type, 'text' => $s('text', 120), 'size' => $one('size', ['sm', 'md', 'lg'], 'md'), 'color' => $one('color', ['white', 'orange'], 'white'), 'align' => $one('align', ['left', 'center'], 'left'), 'url' => $url()],
            'text' => ['type' => $type, 'html' => self::html((string) ($w['html'] ?? '')), 'align' => $one('align', ['left', 'center'], 'left')],
            'image' => ['type' => $type, 'src' => $img(), 'alt' => $s('alt', 150), 'url' => $url(), 'ratio' => $one('ratio', ['auto', '16/9', '4/3', '1/1'], '16/9'), 'rounded' => (bool) ($w['rounded'] ?? true)],
            'button' => ['type' => $type, 'label' => $s('label', 60), 'url' => $url(), 'style' => $one('style', ['solid', 'outline'], 'solid'), 'align' => $one('align', ['left', 'center'], 'left')],
            'links' => ['type' => $type, 'title' => $s('title', 80), 'source' => $one('source', ['manual', 'children'], 'manual'), 'items' => self::linkItems($w['items'] ?? []), 'all_label' => $s('all_label', 60), 'all_url' => $url('all_url')],
            'card' => ['type' => $type, 'image' => $img('image'), 'title' => $s('title', 100), 'text' => $s('text', 220), 'url' => $url(), 'cta' => $s('cta', 40)],
            'promo' => ['type' => $type, 'image' => $img('image'), 'heading' => $s('heading', 100), 'text' => $s('text', 220), 'label' => $s('label', 60), 'url' => $url(), 'height' => $one('height', ['sm', 'md', 'lg'], 'md')],
            'tours' => ['type' => $type, 'title' => $s('title', 80), 'ids' => array_slice(array_values(array_unique(array_filter(array_map('intval', is_array($w['ids'] ?? null) ? $w['ids'] : [])))), 0, 4)],
            'divider' => ['type' => $type],
            'spacer' => ['type' => $type, 'size' => $one('size', ['sm', 'md', 'lg'], 'md')],
        };
    }

    private static function linkItems(mixed $items): array
    {
        $out = [];
        foreach (array_slice(is_array($items) ? $items : [], 0, 14) as $i) {
            $label = mb_substr(trim(strip_tags((string) ($i['label'] ?? ''))), 0, 100);
            if ($label !== '') {
                $out[] = ['label' => $label, 'url' => self::url($i['url'] ?? null), 'description' => mb_substr(trim(strip_tags((string) ($i['description'] ?? ''))), 0, 120)];
            }
        }

        return $out;
    }

    public static function url(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('#^(/[^\s]*|https?://[^\s]+|mailto:[^\s]+|tel:[^\s]+|\#[^\s]*)$#i', $value) ? mb_substr($value, 0, 500) : '';
    }

    public static function image(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('#^(/|https://)[^\s"\'<>]*$#', $value) ? mb_substr($value, 0, 500) : '';
    }

    /** Simple formatting only; scripts, handlers and unusual tags never survive. */
    public static function html(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed|form)\b.*?</\1\s*>#is', '', $html) ?? '';
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4>');
        $html = preg_replace('#\s(on[a-z]+|style|class|id)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html) ?? '';
        $html = preg_replace('#(href)\s*=\s*(["\'])\s*(?!https?://|/|mailto:|tel:|\#)[^"\']*\2#i', 'href="#"', $html) ?? '';

        return mb_substr($html, 0, 5000);
    }
}
