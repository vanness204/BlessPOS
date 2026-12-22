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
    <body class="font-sans antialiased">
        <div class="relative isolate min-h-screen">
            <div class="bless-animated-background" aria-hidden="true"></div>
            @include('layouts.navigation')

            <div class="bless-animated-content lg:ml-[220px]">
                <header class="sticky top-0 z-30 border-b border-[#8fbeaa] bg-[#c2efdd]/90 px-5 py-3 backdrop-blur lg:px-7">
                    <div class="flex h-12 items-center justify-between">
                        @isset($header)
                            {{ $header }}
                        @else
                            <div></div>
                        @endisset
                        <div class="flex items-center gap-3">
                            @unless(auth()->user()->role?->slug === 'tenant-supervisor')
                            <div class="relative" x-data="{ notificationsOpen:false }">
                                <button type="button" @click="notificationsOpen=!notificationsOpen" :aria-expanded="notificationsOpen.toString()" aria-label="Buka notifikasi" class="grid h-9 w-9 place-items-center rounded-lg border border-[#8fbeaa] text-[#142d4e] hover:bg-[#e7f7f0] hover:text-[#0d766d]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
                                    </svg>
                                </button>
                                <div x-show="notificationsOpen" x-cloak @click.outside="notificationsOpen=false" class="absolute right-0 z-50 mt-2 w-72 rounded-xl border border-[#8fbeaa] bg-[#e7f7f0] p-4 shadow-xl">
                                    <p class="text-sm font-black text-slate-800">Notifikasi</p>
                                    <p class="mt-2 text-xs leading-5 text-slate-500">Pembaruan transaksi dapat dilihat pada riwayat penjualan.</p>
                                    <a href="{{ route('transactions.index') }}" class="mt-3 inline-block text-xs font-bold text-[#0d766d] hover:text-[#142d4e]">Buka Riwayat Transaksi →</a>
                                </div>
                            </div>
                            @endunless
                            <div class="relative" x-data="{ profileMenu:false }">
                                <button type="button" @click="profileMenu=!profileMenu" class="flex items-center gap-2 border-l pl-3">
                                    @if(auth()->user()->avatar_path)
                                        <img src="{{ asset('storage/'.auth()->user()->avatar_path) }}" alt="Foto profil" class="h-9 w-9 rounded-full object-cover">
                                    @else
                                        <span class="grid h-9 w-9 place-items-center rounded-full bg-violet-600 text-xs font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                                    @endif
                                    <div class="hidden leading-tight text-left sm:block">
                                        <p class="max-w-40 truncate text-sm font-bold text-slate-800">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-slate-500">{{ auth()->user()->role->name ?? 'Pengguna' }}</p>
                                    </div>
                                    <span class="hidden text-xs text-slate-400 sm:inline">⌄</span>
                                </button>
                                <div x-show="profileMenu" @click.outside="profileMenu=false" x-cloak class="absolute right-0 mt-2 w-52 overflow-hidden rounded-xl border border-[#8fbeaa] bg-[#e7f7f0] shadow-lg">
                                    @unless(auth()->user()->role?->slug === 'tenant-supervisor')
                                    <a href="{{ route('settings.index') }}" class="block px-4 py-3 text-sm font-semibold text-[#142d4e] hover:bg-[#d8f6e8]">Pengaturan Profil</a>
                                    @endunless
                                    <a href="{{ route('profile.edit') }}" class="block px-4 py-3 text-sm font-semibold text-[#142d4e] hover:bg-[#d8f6e8]">Keamanan Akun</a>
                                    <form method="POST" action="{{ route('logout') }}" class="border-t border-[#b4ebd2]">
                                        @csrf
                                        <button type="submit" class="w-full px-4 py-3 text-left text-sm font-bold text-red-600 hover:bg-red-50">Keluar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>
                <main class="px-4 py-5 sm:px-6 lg:px-7">
                    @if(session('success'))
                        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">{{ session('success') }}</div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
