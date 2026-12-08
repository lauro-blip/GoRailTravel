@extends('layouts.app')

@section('title', $page->seo_title ?: ($settings['brand_name'] ?? 'Go Rail Travel'))
@if ($page->meta_description)
    @section('description', $page->meta_description)
@endif
@section('header', 'overlay')

@push('head')
    <link rel="preload" as="image" href="{{ $content['hero']['images'][0] }}" imagesrcset="{{ str_replace('.webp', '-800.webp', $content['hero']['images'][0]) }} 800w, {{ $content['hero']['images'][0] }} 1920w" imagesizes="100vw">
@endpush

@section('content')
    @include('home.hero')
    @include('home.features')
    @include('home.destinations')
    @includeWhen($offer, 'home.offer')
    @include('home.why')
    @include('home.selection')
    @include('home.adventure')
    @includeWhen($trending->isNotEmpty(), 'home.trending')
    @includeWhen($testimonials->isNotEmpty(), 'home.testimonials')
    @include('home.experiences')
    @include('home.guides')
    @includeWhen($partners->isNotEmpty(), 'home.partners')
    @includeWhen($gallery->isNotEmpty(), 'home.gallery')
    @includeWhen($posts->isNotEmpty(), 'home.articles')
@endsection
