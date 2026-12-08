@extends('layouts.app')

@section('content')
    <section class="bg-navy px-4 py-16 text-center text-white">
        <h1 class="font-display text-5xl font-bold">Travel Butler</h1>
        <p class="mx-auto mt-3 max-w-2xl">Tell us about the journey you have in mind.</p>
    </section>
    <div class="mx-auto max-w-2xl px-4 py-14">
        <x-enquiry-form form="butler" id="page-form" />
    </div>
@endsection
