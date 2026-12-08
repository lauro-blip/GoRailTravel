@extends('layouts.app')

@section('content')
    <article class="mx-auto max-w-3xl px-4 py-12">
        @if ($post->published_at)<p class="eyebrow">{{ $post->published_at->format('j F Y') }}</p>@endif
        <h1 class="mt-2 font-display text-4xl font-bold text-navy">{{ $post->title }}</h1>
        @if ($image = \App\Support\Img::url($post->image))<x-img :src="$image" alt="" eager class="mt-6 h-auto w-full rounded-card" />@endif
        <div class="prose-site mt-8">{!! \App\Support\Img::html($post->body) !!}</div>
        <button type="button" @click="$dispatch('open-quote')" class="btn-primary mt-6">Plan My Journey</button>
    </article>
    @include('pages.guides')
@endsection
