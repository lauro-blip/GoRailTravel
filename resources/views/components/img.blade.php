@props(['src', 'alt' => '', 'eager' => false, 'sizes' => '100vw'])
@php
    // Local files get real dimensions, which stops the layout jumping while images load,
    // and library pictures offer their smaller copies so phones do not download the full size.
    static $info = [];
    if (str_starts_with($src, '/') && ! array_key_exists($src, $info)) {
        $file = public_path(ltrim($src, '/'));
        $size = is_file($file) ? getimagesize($file) : null;
        $set = [];
        if ($size && preg_match('#^/storage/media/.+\.webp$#', $src) && ! str_ends_with($src, '-640.webp') && ! str_ends_with($src, '-1000.webp')) {
            foreach ([640, 1000] as $w) {
                $copy = substr($src, 0, -5)."-{$w}.webp";
                if ($w < $size[0] && is_file(public_path(ltrim($copy, '/')))) {
                    $set[] = "{$copy} {$w}w";
                }
            }
            if ($set) {
                $set[] = "{$src} {$size[0]}w";
            }
        }
        $info[$src] = [$size, implode(', ', $set)];
    }
    [$size, $srcset] = $info[$src] ?? [null, ''];
@endphp
<img src="{{ $src }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}" @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif
     @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif {{ $attributes }}>
