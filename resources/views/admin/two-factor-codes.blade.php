@extends('admin.layout')
@section('title', 'Recovery codes')
@section('heading', 'Your recovery codes')
@section('content')
    <div class="adm-card max-w-xl space-y-4">
        <p class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950"><b>Save these now.</b> They are shown once. Each one signs you in a single time if you lose your phone. Keep them somewhere safe, such as a password manager.</p>
        <ul class="grid grid-cols-2 gap-2 font-mono text-lg">
            @foreach ($codes as $code)<li class="rounded bg-[#f2f4f7] px-3 py-1.5 text-center">{{ $code }}</li>@endforeach
        </ul>
        <a class="adm-btn" href="{{ route('admin.settings.edit') }}">I have saved them</a>
    </div>
@endsection
