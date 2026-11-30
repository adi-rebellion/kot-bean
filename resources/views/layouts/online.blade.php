<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ?? 'Order for pickup' }} — {{ $restaurantName ?? config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        <style>
            :root { --brand: {{ $themeColor ?? '#f59e0b' }}; }
        </style>
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased">
        <div class="mx-auto min-h-screen w-full max-w-lg">
            {{ $slot }}
        </div>
        @livewireScripts
    </body>
</html>