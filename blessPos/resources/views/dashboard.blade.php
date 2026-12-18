<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-base font-black text-slate-800">Selamat datang, {{ auth()->user()->name }}!</p>
            <p class="text-xs text-slate-500">Kelola bisnis Anda dengan mudah dan efisien bersama Bless POS</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end justify-end gap-2">
            <input type="hidden" name="period" value="{{ $period }}">
            <label class="text-[10px] font-semibold text-slate-500">Dari
                <input type="date" name="from" value="{{ $dateFrom }}" max="{{ now()->toDateString() }}" required class="mt-1 block rounded-lg border-slate-200 px-2 py-2 text-xs">
            </label>
            <label class="text-[10px] font-semibold text-slate-500">Sampai
                <input type="date" name="to" value="{{ $dateTo }}" max="{{ now()->toDateString() }}" required class="mt-1 block rounded-lg border-slate-200 px-2 py-2 text-xs">
            </label>
            <button type="submit" class="rounded-lg bg-violet-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-violet-800">Terapkan</button>
        </form>

        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-700 via-violet-700 to-fuchsia-700 px-7 py-6 shadow-lg shadow-violet-200">
            <div class="relative z-10">
                <h2 class="text-2xl font-black leading-tight text-white">Bless POS<br><span class="text-violet-100">Satu Sistem, Semua Kebutuhan Bisnis Anda</span></h2>
                <p class="mt-1 text-xs font-medium text-violet-100">Restoran • Kafe • Retail • Fashion • Minimarket • Bakery • Foodcourt</p>
                <a href="{{ route('pos.index') }}" class="mt-3 inline-block rounded-full bg-white px-5 py-2 text-xs font-bold text-violet-800 shadow-sm hover:bg-violet-50">Buka Kasir →</a>
            </div>
            <div class="absolute -right-8 -top-12 h-48 w-48 rounded-full bg-white/10"></div>
            <div class="absolute right-8 top-4 hidden h-24 w-44 rotate-6 rounded-xl border-[8px] border-slate-900 bg-sky-500 shadow-2xl md:block">
                <div class="grid h-full grid-cols-3 gap-1 p-2"><span class="rounded bg-white/40"></span><span class="rounded bg-amber-300"></span><span class="rounded bg-violet-300"></span></div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['Total Penjualan', 'Rp '.number_format($salesToday, 0, ',', '.'), $salesChange, 'chart', 'from-violet-600 to-indigo-700'],
                ['Total Transaksi', $transactionCount, $transactionChange, 'receipt', 'from-sky-500 to-cyan-700'],
                ['Pelanggan Baru', '0', null, 'users', 'from-emerald-500 to-teal-700'],
                ['Pendapatan', 'Rp '.number_format($netRevenue, 0, ',', '.'), $salesChange, 'wallet', 'from-amber-500 to-orange-600'],
            ] as [$label, $value, $change, $icon, $gradient])
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br {{ $gradient }} p-4 text-white shadow-lg">
                    <div class="absolute -right-6 -top-8 h-24 w-24 rounded-full bg-white/10"></div>
                    <div class="flex items-start justify-between">
                        <div><p class="text-xs font-semibold text-white/80">{{ $label }}</p><p class="mt-2 text-xl font-black text-white">{{ $value }}</p></div>
                        <span class="relative grid h-10 w-10 place-items-center rounded-lg bg-white/20 text-sm font-black text-white">{{ strtoupper(substr($icon, 0, 1)) }}</span>
                    </div>
                    @if($change !== null)
                        <p class="mt-3 text-[10px] font-bold"><span class="rounded-full bg-white/20 px-2 py-1">{{ $change > 0 ? '+' : '' }}{{ number_format($change, 1, ',', '.') }}%</span> <span class="font-normal text-white/75">dibanding periode sebelumnya</span></p>
                    @else
                        <p class="mt-3 text-[10px] text-white/75">Belum ada data pembanding</p>
                    @endif
                </div>
            @endforeach
        </div>

        @if($lowStockCount > 0 || $outOfStockCount > 0)
            <section class="rounded-xl border border-amber-200 bg-amber-50/70 p-5" aria-labelledby="inventory-alert-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="inventory-alert-title" class="text-sm font-black text-slate-900">Peringatan Persediaan</h2>
                        <p class="mt-1 text-xs text-slate-600">Ada produk yang perlu diperiksa atau segera di-restock.</p>
                    </div>
                    <a href="{{ route('inventory.index', ['status' => 'low']) }}" class="rounded-lg bg-amber-700 px-3 py-2 text-xs font-bold text-white hover:bg-amber-800">Buka Inventory →</a>
                </div>
                <div class="mt-4 flex flex-wrap gap-2 text-xs font-bold">
                    @if($lowStockCount > 0)
                        <span class="rounded-full bg-amber-100 px-3 py-1.5 text-amber-900">{{ $lowStockCount }} produk menipis</span>
                    @endif
                    @if($outOfStockCount > 0)
                        <a href="{{ route('inventory.index', ['status' => 'out']) }}" class="rounded-full bg-red-100 px-3 py-1.5 text-red-800">{{ $outOfStockCount }} produk habis</a>
                    @endif
                </div>
                @if($lowStockProducts->isNotEmpty())
                    <div class="mt-4 divide-y divide-amber-200/70">
                        @foreach($lowStockProducts as $product)
                            <div class="flex items-center justify-between gap-4 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-slate-800">{{ $product->name }}</p>
                                    <p class="mt-0.5 text-[10px] text-slate-500">{{ $product->sku ?: 'Tanpa SKU' }} · Minimum {{ number_format($product->minimum_stock, 0, ',', '.') }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-black text-amber-900">{{ number_format($product->stock, 0, ',', '.') }} tersisa</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-[2fr_1fr]">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-slate-800">Grafik Penjualan</h2>
                    <div class="flex gap-1 text-[10px] font-bold">
                        @foreach([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari', 365 => '1 Tahun'] as $days => $label)
                            <a href="{{ route('dashboard', ['period' => $days, 'from' => $dateFrom, 'to' => $dateTo]) }}" class="rounded-md px-2 py-1.5 {{ $period === $days ? 'bg-violet-600 text-white' : 'bg-slate-100' }}">{{ $label }}</a>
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
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-black">Status Langganan</h2>
                        <span class="rounded-full px-2 py-1 text-[9px] font-bold {{ $subscriptionActive ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $subscriptionActive ? 'Langganan aktif' : 'Belum berlangganan' }}
                        </span>
                    </div>
                    <div class="mt-3 rounded-xl bg-slate-800 p-4 text-white">
                        @if($subscriptionActive)
                            <p class="text-xs font-bold">Paket {{ $activePlanName ?? 'langganan' }} aktif</p>
                            <p class="mt-2 text-sm font-semibold text-slate-300">Aktif sampai {{ $subscriptionEndsAt->format('d M Y') }}</p>
                        @elseif($subscriptionEndsAt)
                            <p class="text-xs font-bold">Masa langganan telah berakhir</p>
                            <p class="mt-2 text-sm font-semibold text-slate-300">Berakhir pada {{ $subscriptionEndsAt->format('d M Y') }}</p>
                        @else
                            <p class="text-xs font-bold">Belum ada paket aktif</p>
                            <p class="mt-2 text-sm font-semibold text-slate-300">Pilih paket untuk melihat opsi berlangganan</p>
                        @endif
                        <a href="{{ route('subscription.index') }}" class="mt-3 inline-block rounded-lg bg-white px-3 py-2 text-[10px] font-bold text-slate-800 hover:bg-violet-50">{{ $subscriptionActive ? 'Kelola Paket →' : 'Lihat Paket →' }}</a>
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
                <div class="flex items-center justify-between"><h2 class="text-sm font-black">Aktivitas Terbaru</h2><a href="{{ route('transactions.index') }}" class="text-[10px] font-bold text-violet-700">Lihat Semua →</a></div>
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
            <div class="relative flex items-center justify-between rounded-xl bg-violet-50 px-5" x-data="{ helpOpen:false }">
                <div><p class="text-xs font-black text-slate-800">Butuh Bantuan?</p><p class="mt-1 text-[10px] text-slate-500">Pusat bantuan Bless POS</p></div>
                <button type="button" @click="helpOpen=!helpOpen" :aria-expanded="helpOpen.toString()" class="rounded-lg bg-violet-700 px-4 py-2 text-[10px] font-bold text-white hover:bg-violet-800">Chat Sekarang →</button>
                <div x-show="helpOpen" x-cloak @click.outside="helpOpen=false" class="absolute bottom-14 right-3 z-20 w-72 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-xl">
                    <p class="text-sm font-black text-slate-800">Pusat Bantuan</p>
                    @if(config('services.blesspos_support_whatsapp'))
                        <p class="mt-2 text-xs leading-5 text-slate-500">Hubungi tim support melalui WhatsApp.</p>
                        <a target="_blank" rel="noopener noreferrer" href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.blesspos_support_whatsapp')) }}?text={{ rawurlencode('Halo Bless POS, saya membutuhkan bantuan.') }}" class="mt-3 inline-block rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white">Buka WhatsApp</a>
                    @else
                        <p class="mt-2 text-xs leading-5 text-slate-500">Nomor WhatsApp support belum dikonfigurasi. Admin dapat mengaturnya melalui variabel BLESSPOS_SUPPORT_WHATSAPP.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
