<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-base font-black text-slate-800">Selamat datang, {{ auth()->user()->name }}!</p>
            <p class="text-xs text-slate-500">Kelola bisnis Anda dengan mudah dan efisien bersama Bless POS</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        <div class="flex items-center justify-end">
            <button class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm">22/11/2026 - 22/11/2026 ⌄</button>
        </div>

        <div class="relative overflow-hidden rounded-xl bg-gradient-to-r from-indigo-100 via-violet-100 to-fuchsia-100 px-7 py-5">
            <div class="relative z-10">
                <h2 class="text-2xl font-black leading-tight text-indigo-950">Bless POS<br><span class="text-violet-800">Satu Sistem, Semua Kebutuhan Bisnis Anda</span></h2>
                <p class="mt-1 text-xs font-medium text-violet-700">Restoran • Kafe • Retail • Fashion • Minimarket • Bakery • Foodcourt</p>
                <a href="{{ route('pos.index') }}" class="mt-3 inline-block rounded-full bg-violet-700 px-5 py-2 text-xs font-bold text-white">Pelajari Selengkapnya →</a>
            </div>
            <div class="absolute right-8 top-4 hidden h-24 w-44 rotate-6 rounded-xl border-[8px] border-slate-900 bg-sky-500 shadow-2xl md:block">
                <div class="grid h-full grid-cols-3 gap-1 p-2"><span class="rounded bg-white/40"></span><span class="rounded bg-amber-300"></span><span class="rounded bg-violet-300"></span></div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['Total Penjualan', 'Rp '.number_format($salesToday, 0, ',', '.'), '+12.5%', 'chart'],
                ['Total Transaksi', $transactionCount, '+8.3%', 'receipt'],
                ['Pelanggan Baru', '0', '0%', 'users'],
                ['Pendapatan Hari Ini', 'Rp '.number_format($netRevenue, 0, ',', '.'), '+10.1%', 'wallet'],
            ] as [$label, $value, $change, $icon])
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between">
                        <div><p class="text-xs font-semibold text-slate-600">{{ $label }}</p><p class="mt-2 text-xl font-black text-slate-900">{{ $value }}</p></div>
                        <span class="grid h-10 w-10 place-items-center rounded-lg bg-violet-100 text-sm font-black text-violet-700">{{ strtoupper(substr($icon, 0, 1)) }}</span>
                    </div>
                    <p class="mt-2 text-[10px] font-bold text-emerald-600">{{ $change }} <span class="font-normal text-slate-400">dari periode lalu</span></p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-[2fr_1fr]">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-slate-800">Grafik Penjualan</h2>
                    <div class="flex gap-1 text-[10px] font-bold">
                        @foreach([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari', 365 => '1 Tahun'] as $days => $label)
                            <a href="{{ route('dashboard', ['period' => $days]) }}" class="rounded-md px-2 py-1.5 {{ $period === $days ? 'bg-violet-600 text-white' : 'bg-slate-100' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                @if(array_sum($chartValues) > 0)
                    @php($maxChartValue = max($chartValues) ?: 1)
                    <div class="mt-5 flex h-44 items-end gap-3 border-b border-l border-slate-200 px-3 pb-3">
                        @foreach($chartValues as $value)
                            <div class="flex-1 rounded-t-md bg-gradient-to-t from-violet-600 to-violet-300" style="height: {{ max(4, ($value / $maxChartValue) * 100) }}%" title="Rp {{ number_format($value, 0, ',', '.') }}"></div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between overflow-hidden text-[9px] text-slate-400">
                        @foreach($chartLabels as $label)<span class="whitespace-nowrap">{{ $label }}</span>@endforeach
                    </div>
                @else
                    <div class="mt-5 grid h-44 place-items-center rounded-lg border border-dashed border-slate-200 bg-slate-50 text-xs text-slate-400">Belum ada data penjualan pada periode ini.</div>
                @endif
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between"><h2 class="text-sm font-black">Status Langganan</h2><span class="rounded-full bg-emerald-100 px-2 py-1 text-[9px] font-bold text-emerald-700">Aktif</span></div>
                    <div class="mt-3 rounded-xl bg-slate-800 p-4 text-white">
                        <p class="text-xs font-bold">Belum ada paket aktif</p>
                        <p class="mt-2 text-sm font-semibold text-slate-300">Informasi langganan belum tersedia</p>
                        <button class="mt-3 rounded-lg bg-white px-3 py-2 text-[10px] font-bold text-slate-800">Lihat Paket →</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="text-sm font-black">Produk Terlaris</h2><a href="{{ route('products.index') }}" class="text-[10px] font-bold text-violet-700">Lihat Semua →</a></div>
                <div class="mt-4 space-y-3">
                    @forelse($topProducts as $index => $product)
                        <div class="flex items-center gap-3"><span class="w-4 text-xs font-bold text-slate-400">{{ $index + 1 }}</span><span class="grid h-9 w-9 place-items-center rounded-lg bg-orange-100">P</span><div class="min-w-0 flex-1"><p class="truncate text-xs font-bold">{{ $product->product_name }}</p><div class="mt-1 h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full bg-violet-500" style="width: {{ min(100, 35 + $index * 13) }}%"></div></div></div><span class="text-[10px] text-slate-400">{{ $product->sold_quantity }} unit</span></div>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-400">Belum ada data produk.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="text-sm font-black">Transaksi Terbaru</h2><a href="{{ route('transactions.index') }}" class="text-[10px] font-bold text-violet-700">Lihat Semua →</a></div>
                <div class="mt-3 overflow-x-auto"><table class="w-full text-[10px]"><thead class="text-slate-400"><tr><th class="pb-2 text-left">Invoice</th><th class="pb-2 text-left">Waktu</th><th class="pb-2 text-right">Total</th></tr></thead><tbody>@forelse($recentTransactions as $transaction)<tr class="border-t"><td class="py-3 font-bold text-violet-700">{{ $transaction->invoice_number }}</td><td class="py-3">{{ $transaction->created_at->format('d/m H:i') }}</td><td class="py-3 text-right font-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="3" class="py-8 text-center text-slate-400">Belum ada transaksi.</td></tr>@endforelse</tbody></table></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="text-sm font-black">Aktivitas Terbaru</h2><button class="text-[10px] font-bold text-violet-700">Lihat Semua →</button></div>
                <div class="mt-4 space-y-4">
                    @forelse($recentTransactions as $transaction)
                        <div class="flex gap-3"><span class="mt-1 h-2.5 w-2.5 rounded-full bg-emerald-500"></span><div><p class="text-[10px] font-semibold text-slate-700">Transaksi {{ $transaction->invoice_number }} berhasil diproses.</p><p class="mt-1 text-[9px] text-slate-400">{{ $transaction->created_at->diffForHumans() }}</p></div></div>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-400">Belum ada aktivitas terbaru.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="grid gap-4 rounded-xl border border-slate-200 bg-white p-4 lg:grid-cols-[1fr_1fr]">
            <div>
                <p class="mb-3 text-xs font-black text-slate-700"><span class="mr-2 rounded-full bg-emerald-500 px-2 py-1 text-white">✓</span>Kesehatan Sistem</p>
                <div class="grid grid-cols-2 gap-2 text-[10px] sm:grid-cols-4"><span class="rounded-lg border px-3 py-2 text-center font-semibold">Server <b class="text-emerald-600">Aktif</b></span><span class="rounded-lg border px-3 py-2 text-center font-semibold">Database <b class="text-emerald-600">Aktif</b></span><span class="rounded-lg border px-3 py-2 text-center font-semibold">API <b class="text-emerald-600">Aktif</b></span><span class="rounded-lg border px-3 py-2 text-center font-semibold">Gateway <b class="text-emerald-600">Aktif</b></span></div>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-violet-50 px-5"><div><p class="text-xs font-black text-slate-800">Butuh Bantuan?</p><p class="mt-1 text-[10px] text-slate-500">Tim support siap membantu Anda 24/7</p></div><button class="rounded-lg bg-violet-700 px-4 py-2 text-[10px] font-bold text-white">Chat Sekarang →</button></div>
        </div>
    </div>
</x-app-layout>
