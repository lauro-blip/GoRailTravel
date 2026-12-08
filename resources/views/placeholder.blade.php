<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-ink">
    <main class="mx-auto max-w-2xl p-8">
        <h1 class="font-display text-3xl text-navy">{{ $title }}</h1>
        <p class="mt-4">Content is imported. The page design is built in the next phase.</p>
    </main>
</body>
</html>
