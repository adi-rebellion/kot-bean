<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ $title ?? 'Go Expenses' }} — KotBean</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased bg-emerald-50/40 text-slate-900">
    <div class="min-h-screen">
        <header class="border-b border-emerald-200/80 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-700">Temporary trip splitter</p>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Go Expenses</h1>
                </div>
                <p class="hidden text-right text-sm text-slate-500 sm:block">No login — share this link with everyone on the trip.</p>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-8">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>