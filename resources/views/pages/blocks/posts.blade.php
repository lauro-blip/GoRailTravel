<div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
    @foreach ($posts as $post)
        <article class="relative flex flex-col overflow-hidden rounded-card bg-white text-navy shadow-card">
            @if ($image = \App\Support\Img::url($post->image))<x-img :src="$image" alt="" class="aspect-[16/10] w-full object-cover" />@endif
            <div class="flex flex-1 flex-col p-5">
                <h3 class="font-display text-xl font-bold leading-tight">{{ $post->title }}</h3>
                <p class="mb-4 mt-2 line-clamp-3 text-sm leading-6 text-ink">{{ $post->excerpt }}</p>
                <a href="{{ $post->path() }}" class="mt-auto w-fit rounded-[3px] bg-blue px-7 py-2.5 text-sm font-semibold text-white after:absolute after:inset-0 hover:bg-navy">Read Now<span class="sr-only">: {{ $post->title }}</span></a>
            </div>
        </article>
    @endforeach
</div>
