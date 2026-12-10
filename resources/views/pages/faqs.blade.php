@extends('layouts.app')

@section('content')
    <section class="bg-navy px-4 py-20 text-center text-white md:py-28"><h1 class="font-display text-5xl font-bold">Frequently Asked Questions</h1></section>
    <div class="mx-auto max-w-3xl space-y-3 px-4 py-14">
        @forelse ($faqs as $faq)
            <details class="rounded-card border border-black/10">
                <summary class="cursor-pointer p-4 font-display text-lg font-semibold text-navy">{{ $faq->question }}</summary>
                <p class="whitespace-pre-line px-4 pb-4">{{ $faq->answer }}</p>
            </details>
        @empty
            <p class="text-center">Have a question? Our travel specialists are happy to help.</p>
        @endforelse
        <p class="pt-6 text-center"><button type="button" @click="$dispatch('open-quote', { kind: 'question' })" class="btn-primary">Ask us a question</button></p>
    </div>
@endsection
