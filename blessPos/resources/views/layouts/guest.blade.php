<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/blesspos-logo.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#142d4e] antialiased">
        <div class="relative isolate flex min-h-screen flex-col items-center justify-center overflow-hidden pt-6 sm:pt-0">
            <div class="bless-animated-background" aria-hidden="true"></div>
            <div class="bless-animated-content">
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-[#0d766d]" />
                </a>
            </div>

            <div class="bless-animated-content mt-6 w-full overflow-hidden rounded-xl border border-[#8fbeaa] bg-[#c2efdd]/95 px-6 py-4 shadow-xl backdrop-blur sm:max-w-md sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
