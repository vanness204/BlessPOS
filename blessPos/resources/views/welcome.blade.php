<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BLESS POS | Point of Sale & Business Management</title>
    <link rel="icon" type="image/png" href="{{ asset('images/blesspos-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#dff6e9] text-[#142d4e]">
<div class="relative isolate min-h-screen">
    <div class="bless-animated-background" aria-hidden="true"></div>
    <nav class="bless-animated-content relative z-10 border-b border-[#8fbeaa] bg-[#c2efdd]/85 backdrop-blur">
        <div class="mx-auto flex h-20 max-w-7xl items-center px-6">
            <a href="/" class="flex items-center gap-3 text-[#142d4e]"><x-application-logo class="h-11 w-11 rounded-xl object-contain text-[#0d766d]" /><span class="text-xl font-bold">BLESS POS</span></a>
            <div class="ml-auto">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-[#0d9488] px-5 py-3 font-bold text-white hover:bg-[#0d766d]">Buka Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-[#0d9488] px-5 py-3 font-bold text-white hover:bg-[#0d766d]">Masuk</a>
                @endauth
            </div>
        </div>
    </nav>
    <main class="bless-animated-content relative z-10 mx-auto grid min-h-[calc(100vh-80px)] max-w-7xl items-center gap-12 px-6 py-16 lg:grid-cols-2">
        <div>
            <div class="mb-6 inline-flex rounded-full border border-[#8fbeaa] bg-[#e7f7f0] px-4 py-2 text-sm font-semibold text-[#0d766d]">Android • Windows • Web Dashboard</div>
            <h1 class="max-w-3xl text-5xl font-black leading-tight text-[#142d4e] md:text-7xl">Satu aplikasi untuk seluruh operasional <span class="text-[#0d9488]">bisnis.</span></h1>
            <p class="mt-6 max-w-xl text-lg leading-8 text-[#355b54]">Kelola kasir, stok, pembelian, karyawan, absensi, shift, tenant foodcourt, dan laporan dalam satu ekosistem Bless POS.</p>
            <div class="mt-9 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-[#0d9488] px-6 py-4 font-bold text-white hover:bg-[#0d766d]">Mulai Sekarang</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-[#0d9488] px-6 py-4 font-bold text-white hover:bg-[#0d766d]">Masuk ke Sistem</a>
                @endauth
                <a href="#fitur" class="rounded-xl border border-[#8fbeaa] bg-[#e7f7f0] px-6 py-4 font-semibold text-[#142d4e] hover:bg-[#d8f6e8]">Lihat Fitur</a>
            </div>
        </div>
        <div class="relative">
            <div class="absolute -inset-8 rounded-full bg-[#0d9488]/10 blur-3xl"></div>
            <div class="relative rounded-[2rem] border border-[#8fbeaa] bg-[#c2efdd] p-5 shadow-2xl shadow-emerald-900/10">
                <div class="mb-4 flex gap-2"><span class="h-3 w-3 rounded-full bg-[#85dbb7]"></span><span class="h-3 w-3 rounded-full bg-[#4cc49c]"></span><span class="h-3 w-3 rounded-full bg-[#0d9488]"></span></div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-xl bg-[#d8f6e8] p-4"><p class="text-xs text-[#52776b]">Omzet Hari Ini</p><p class="mt-2 text-xl font-bold text-[#0d766d]">Rp 4.8 Jt</p></div>
                    <div class="rounded-xl bg-[#b4ebd2] p-4"><p class="text-xs text-[#52776b]">Transaksi</p><p class="mt-2 text-xl font-bold text-[#0d766d]">128</p></div>
                    <div class="rounded-xl bg-[#a8dfc9] p-4"><p class="text-xs text-[#355b54]">Stok Menipis</p><p class="mt-2 text-xl font-bold text-[#142d4e]">9</p></div>
                </div>
                <div class="mt-3 rounded-xl bg-[#e7f7f0] p-5 text-[#142d4e]"><div class="flex items-center justify-between"><strong>Transaksi Terbaru</strong><span class="text-xs text-[#52776b]">Hari ini</span></div><div class="mt-4 space-y-3">@foreach(['Nasi Goreng','Ayam Geprek','Es Teh Manis'] as $item)<div class="flex justify-between border-b border-[#b4ebd2] pb-3 text-sm"><span>{{ $item }}</span><strong>Rp 28.000</strong></div>@endforeach</div></div>
            </div>
        </div>
    </main>
    <section id="fitur" class="bless-animated-content relative z-10 bg-[#e7f7f0] py-20 text-[#142d4e]">
        <div class="mx-auto max-w-7xl px-6">
            <p class="text-sm font-bold uppercase tracking-widest text-[#0d766d]">Ekosistem lengkap</p>
            <h2 class="mt-3 text-4xl font-black">Semua operasional dalam satu dashboard.</h2>
            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['title' => 'Kasir & POS', 'illustration' => 'pos'],
                    ['title' => 'Manajemen Produk', 'illustration' => 'products'],
                    ['title' => 'Stok & Supplier', 'illustration' => 'stock'],
                    ['title' => 'Karyawan & Laporan', 'illustration' => 'reports'],
                ] as $feature)
                    <div class="rounded-2xl border border-[#8fbeaa] bg-[#c2efdd] p-6 shadow-sm shadow-emerald-900/5">
                        <div class="grid h-14 w-14 place-items-center rounded-2xl bg-[#d8f6e8] ring-1 ring-[#8fbeaa]">
                            @if ($feature['illustration'] === 'pos')
                                <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                    <rect x="4" y="5" width="24" height="16" rx="3" fill="#E7F7F0" stroke="#142D4E" stroke-width="2"/>
                                    <path d="M9 10h14M9 14h8" stroke="#0D9488" stroke-width="2" stroke-linecap="round"/>
                                    <path d="M11 21v5m10-5v5m-13 0h16" stroke="#142D4E" stroke-width="2" stroke-linecap="round"/>
                                    <circle cx="23" cy="14" r="1" fill="#0D9488"/>
                                </svg>
                            @elseif ($feature['illustration'] === 'products')
                                <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                    <path d="m16 3 12 6.5v13L16 29 4 22.5v-13L16 3Z" fill="#E7F7F0" stroke="#142D4E" stroke-width="2" stroke-linejoin="round"/>
                                    <path d="m4.5 9.5 11.5 6 11.5-6M16 16v12" stroke="#0D9488" stroke-width="2" stroke-linejoin="round"/>
                                    <path d="m10 6.2 12 6.4" stroke="#0D9488" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            @elseif ($feature['illustration'] === 'stock')
                                <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                    <path d="M3 14 15 5l12 9v13H3V14Z" fill="#E7F7F0" stroke="#142D4E" stroke-width="2" stroke-linejoin="round"/>
                                    <path d="M9 27v-9h12v9M7 14h16" stroke="#0D9488" stroke-width="2" stroke-linejoin="round"/>
                                    <path d="M23 20h4l3 3v4h-7v-7Z" fill="#B4EBD2" stroke="#142D4E" stroke-width="1.7" stroke-linejoin="round"/>
                                    <circle cx="25" cy="27" r="1.5" fill="#142D4E"/>
                                    <circle cx="29" cy="27" r="1.5" fill="#142D4E"/>
                                </svg>
                            @else
                                <svg class="h-8 w-8" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                    <circle cx="11" cy="10" r="4" fill="#B4EBD2" stroke="#142D4E" stroke-width="2"/>
                                    <path d="M3.5 25c.5-4 3.2-6 7.5-6s7 2 7.5 6v2h-15v-2Z" fill="#E7F7F0" stroke="#142D4E" stroke-width="2" stroke-linejoin="round"/>
                                    <path d="M21 25V8h7v17M20 25h10" stroke="#0D9488" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="m22.5 18 2-3 1.5 1.5 2-3.5" stroke="#142D4E" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            @endif
                        </div>
                        <h3 class="mt-5 font-bold">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-[#355b54]">Kelola operasi tenant secara terstruktur, cepat, dan aman.</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</div>
</body>
</html>
