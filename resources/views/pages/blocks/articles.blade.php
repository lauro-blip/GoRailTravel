@php($articles = \App\Models\Post::published()->where('excerpt', '!=', '')->with('urlPaths')->latest('published_at')->orderBy('id')->take(3)->get())
@if ($articles->isNotEmpty())
<section class="px-4 py-12 md:py-16">
    <div class="mx-auto max-w-[1300px] text-navy">
        <p class="eyebrow mb-3 w-full justify-center">From the Blog</p>
        <h2 class="mb-8 text-center font-display text-3xl font-bold md:text-[44px]">{{ $title ?? 'Explore Our Articles' }}</h2>
        @include('pages.blocks.posts', ['posts' => $articles])
    </div>
</section>
@endif
