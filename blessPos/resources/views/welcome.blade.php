<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BLESS POS | Point of Sale & Business Management</title>
    <link rel="icon" type="image/png" href="{{ asset('images/blesspos-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-white">
    <nav class="border-b border-white/10">
        <div class="mx-auto flex h-20 max-w-7xl items-center px-6">
            <a href="/" class="flex items-center gap-3"><x-application-logo class="h-11 w-11 rounded-xl object-contain" /><span class="text-xl font-bold">BLESS POS</span></a>
            <div class="ml-auto">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-emerald-500 px-5 py-3 font-bold text-slate-950">Buka Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-white px-5 py-3 font-bold text-slate-950">Masuk</a>
                @endauth
            </div>
        </div>
    </nav>
    <main class="mx-auto grid min-h-[calc(100vh-80px)] max-w-7xl items-center gap-12 px-6 py-16 lg:grid-cols-2">
        <div>
            <div class="mb-6 inline-flex rounded-full border border-emerald-400/30 bg-emerald-400/10 px-4 py-2 text-sm font-semibold text-emerald-300">Android • Windows • Web Dashboard</div>
            <h1 class="max-w-3xl text-5xl font-black leading-tight md:text-7xl">Satu aplikasi untuk seluruh operasional <span class="text-emerald-400">bisnis.</span></h1>
            <p class="mt-6 max-w-xl text-lg leading-8 text-slate-300">Kelola kasir, stok, pembelian, karyawan, absensi, shift, tenant foodcourt, dan laporan dalam satu ekosistem Bless POS.</p>
            <div class="mt-9 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-xl bg-emerald-500 px-6 py-4 font-bold text-slate-950">Mulai Sekarang</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl bg-emerald-500 px-6 py-4 font-bold text-slate-950">Masuk ke Sistem</a>
                @endauth
                <a href="#fitur" class="rounded-xl border border-white/15 px-6 py-4 font-semibold">Lihat Fitur</a>
            </div>
        </div>
        <div class="relative">
            <div class="absolute -inset-8 rounded-full bg-emerald-500/10 blur-3xl"></div>
            <div class="relative rounded-[2rem] border border-white/10 bg-slate-900 p-5 shadow-2xl">
                <div class="mb-4 flex gap-2"><span class="h-3 w-3 rounded-full bg-red-400"></span><span class="h-3 w-3 rounded-full bg-amber-400"></span><span class="h-3 w-3 rounded-full bg-emerald-400"></span></div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-xl bg-emerald-500/10 p-4"><p class="text-xs text-slate-400">Omzet Hari Ini</p><p class="mt-2 text-xl font-bold text-emerald-300">Rp 4.8 Jt</p></div>
                    <div class="rounded-xl bg-blue-500/10 p-4"><p class="text-xs text-slate-400">Transaksi</p><p class="mt-2 text-xl font-bold text-blue-300">128</p></div>
                    <div class="rounded-xl bg-amber-500/10 p-4"><p class="text-xs text-slate-400">Stok Menipis</p><p class="mt-2 text-xl font-bold text-amber-300">9</p></div>
                </div>
                <div class="mt-3 rounded-xl bg-white p-5 text-slate-900"><div class="flex items-center justify-between"><strong>Transaksi Terbaru</strong><span class="text-xs text-slate-400">Hari ini</span></div><div class="mt-4 space-y-3">@foreach(['Nasi Goreng','Ayam Geprek','Es Teh Manis'] as $item)<div class="flex justify-between border-b pb-3 text-sm"><span>{{ $item }}</span><strong>Rp 28.000</strong></div>@endforeach</div></div>
            </div>
        </div>
    </main>
    <section id="fitur" class="bg-white py-20 text-slate-900">
        <div class="mx-auto max-w-7xl px-6"><p class="text-sm font-bold uppercase tracking-widest text-emerald-600">Ekosistem lengkap</p><h2 class="mt-3 text-4xl font-black">Semua operasional dalam satu dashboard.</h2><div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">@foreach(['Kasir & POS','Manajemen Produk','Stok & Supplier','Karyawan & Laporan'] as $feature)<div class="rounded-2xl border border-slate-200 p-6"><div class="h-10 w-10 rounded-xl bg-emerald-100"></div><h3 class="mt-5 font-bold">{{ $feature }}</h3><p class="mt-2 text-sm leading-6 text-slate-500">Kelola operasi tenant secara terstruktur, cepat, dan aman.</p></div>@endforeach</div></div>
    </section>
</body>
</html>
