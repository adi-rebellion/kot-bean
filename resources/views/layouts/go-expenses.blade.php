<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b3d34">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <title>{{ $title ?? 'Go Expenses' }} — KotBean</title>

    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/go-expenses.js'])
    @livewireStyles
</head>
<body class="go-expenses font-sans antialiased text-slate-900">
    <div class="go-expenses-shell min-h-dvh">
        <header class="go-expenses-header safe-top sticky top-0 z-30">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3 sm:px-6 sm:py-4">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/15 text-sm font-bold tracking-tight text-amber-200 ring-1 ring-white/20">Go</span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-emerald-100/80">Trip splitter</p>
                        <h1 class="truncate text-lg font-bold tracking-tight text-white sm:text-xl">
                            <a href="{{ route('go-expenses') }}" class="text-white">Go Expenses</a>
                        </h1>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 pb-32 pt-4 sm:px-6 sm:pb-10 sm:pt-6">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
