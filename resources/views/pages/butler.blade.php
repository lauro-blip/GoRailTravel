@extends('layouts.app')

@section('content')
    <section class="bg-navy px-4 py-20 text-center text-white md:py-28">
        <h1 class="font-display text-5xl font-bold">Travel Butler</h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg">Tell us about the journey you have in mind.</p>
    </section>
    <div class="mx-auto max-w-2xl px-4 py-14">
        <x-enquiry-form form="butler" id="page-form" />
    </div>
@endsection
