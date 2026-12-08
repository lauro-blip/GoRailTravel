@props(['src', 'alt' => '', 'eager' => false])
@php
    // Local files get real dimensions, which stops the layout jumping while images load.
    static $sizes = [];
    if (str_starts_with($src, '/') && ! array_key_exists($src, $sizes)) {
        $file = public_path(ltrim($src, '/'));
        $sizes[$src] = is_file($file) ? getimagesize($file) : null;
    }
    $size = $sizes[$src] ?? null;
@endphp
<img src="{{ $src }}" alt="{{ $alt }}" @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif
     @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif {{ $attributes }}>
