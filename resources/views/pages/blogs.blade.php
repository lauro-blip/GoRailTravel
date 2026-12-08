@extends('layouts.app')

@section('content')
    <section class="bg-navy px-4 py-16 text-center text-white"><h1 class="font-display text-5xl font-bold">Blogs</h1></section>
    <div class="mx-auto grid max-w-[1300px] gap-5 px-4 py-12 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($posts as $post)
            <article class="relative overflow-hidden rounded-card border border-black/10">
                @if ($image = \App\Support\Img::url($post->image))<x-img :src="$image" alt="" class="aspect-[16/10] w-full object-cover" />@endif
                <div class="p-5">
                    <h2 class="font-display text-xl font-bold text-navy"><a href="{{ $post->path() }}" class="after:absolute after:inset-0">{{ $post->title }}</a></h2>
                    <p class="mt-2 line-clamp-3 text-sm text-muted">{{ $post->excerpt }}</p>
                </div>
            </article>
        @empty
            <p>No articles yet.</p>
        @endforelse
    </div>
@endsection
