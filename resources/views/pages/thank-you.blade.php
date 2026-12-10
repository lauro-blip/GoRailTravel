@extends('layouts.app')

@section('content')
    @include('pages.blocks.hero', ['survey' => false, 'centre' => true])
    @if (session('enquiry'))
        <p class="px-4 py-6 text-center text-lg" role="status">Your enquiry has been received.@if ($phone) Need us sooner? Call <a class="text-blue underline" href="{{ $tel }}">{{ $phone }}</a>.@endif</p>
    @endif
    @foreach ($blocks as $index => $block)
        @include('pages.blocks.block')
    @endforeach
@endsection
