<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · Go Rail Travel admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f2f4f7] font-sans text-ink">
    @auth('admin')
        <header class="bg-navy text-white">
            <div class="mx-auto flex max-w-[1300px] flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-sm">
                <a href="{{ route('admin.dashboard') }}" class="mr-2 font-bold">Go Rail Travel admin</a>
                <a href="{{ route('admin.enquiries.index') }}" class="hover:text-orange">Enquiries</a>
                @foreach (\App\Support\AdminResources::all() as $key => $item)
                    <a href="{{ route('admin.resource.index', $key) }}" class="hover:text-orange">{{ $item['label'] }}</a>
                @endforeach
                <a href="{{ route('admin.media.index') }}" class="hover:text-orange">Media</a>
                <a href="{{ route('admin.subscribers.index') }}" class="hover:text-orange">Newsletter</a>
                <a href="{{ route('admin.settings.edit') }}" class="hover:text-orange">Settings</a>
                <a href="/" target="_blank" class="ml-auto hover:text-orange">View site</a>
                <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="hover:text-orange">Sign out</button></form>
            </div>
        </header>
    @endauth
    <main class="mx-auto max-w-[1300px] px-4 py-6">
        @if (session('status'))<p class="mb-4 rounded border border-green-300 bg-green-50 p-3 text-sm text-green-900" role="status">{{ session('status') }}</p>@endif
        @if ($errors->any())
            <div class="mb-4 rounded border border-red-300 bg-red-50 p-3 text-sm text-red-800" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
