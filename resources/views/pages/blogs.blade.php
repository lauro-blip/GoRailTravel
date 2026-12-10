@extends('layouts.app')

@section('content')
    @include('pages.blocks.hero', ['survey' => $survey])
    <section class="px-4 py-12 md:py-16">
        <div class="mx-auto max-w-[1300px]">
            <h2 class="sr-only">Articles</h2>
            @if ($posts->isNotEmpty())
                @include('pages.blocks.posts')
            @else
                <p class="text-center">No articles yet.</p>
            @endif
        </div>
    </section>
    @foreach ($blocks as $index => $block)
        @include('pages.blocks.block')
    @endforeach
@endsection
