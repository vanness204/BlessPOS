<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-base font-black text-[#142d4e]">Selamat datang, {{ auth()->user()->name }}!</p>
            <p class="text-xs text-[#52776b]">Kelola bisnis Anda dengan mudah dan efisien bersama Bless POS</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end justify-end gap-2">
            <input type="hidden" name="period" value="{{ $period }}">
            <label class="text-[10px] font-semibold text-[#355b54]">Dari
                <input type="date" name="from" value="{{ $dateFrom }}" max="{{ now()->toDateString() }}" required class="mt-1 block rounded-lg border-[#8fbeaa] bg-[#e7f7f0] px-2 py-2 text-xs text-[#142d4e] focus:border-[#0d9488] focus:ring-[#0d9488]">
            </label>
            <label class="text-[10px] font-semibold text-[#355b54]">Sampai
                <input type="date" name="to" value="{{ $dateTo }}" max="{{ now()->toDateString() }}" required class="mt-1 block rounded-lg border-[#8fbeaa] bg-[#e7f7f0] px-2 py-2 text-xs text-[#142d4e] focus:border-[#0d9488] focus:ring-[#0d9488]">
            </label>
            <button type="submit" class="rounded-lg bg-[#0d9488] px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-[#0d766d]">Terapkan</button>
        </form>

        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#d8f6e8] via-[#c2efdd] to-[#a8dfc9] px-7 py-6 shadow-lg shadow-emerald-900/10">
            <div class="relative z-10">
                <h2 class="text-2xl font-black leading-tight text-[#142d4e]">Bless POS<br><span class="text-[#0d766d]">Satu Sistem, Semua Kebutuhan Bisnis Anda</span></h2>
                <p class="mt-1 text-xs font-medium text-[#355b54]">Restoran • Kafe • Retail • Fashion • Minimarket • Bakery • Foodcourt</p>
                <p class="mt-3 inline-block rounded-full bg-[#e7f7f0] px-5 py-2 text-xs font-bold text-[#142d4e]">Kasir tersedia melalui aplikasi BlessPOS di HP/tablet.</p>
            </div>
            <div class="absolute -right-8 -top-12 h-48 w-48 rounded-full bg-white/30"></div>
            <div class="absolute right-8 top-4 hidden h-24 w-44 rotate-6 rounded-xl border-[8px] border-[#0d766d] bg-[#a8dfc9] shadow-2xl md:block">
                <div class="grid h-full grid-cols-3 gap-1 p-2"><span class="rounded bg-[#e7f7f0]"></span><span class="rounded bg-[#8fdeb5]"></span><span class="rounded bg-[#b4ebd2]"></span></div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach([
                ['Total Penjualan', 'Rp '.number_format($salesToday, 0, ',', '.'), $salesChange, 'chart', 'bg-[#c2efdd]'],
                ['Total Transaksi', $transactionCount, $transactionChange, 'receipt', 'bg-[#b4ebd2]'],
                ['Pelanggan Baru', '0', null, 'users', 'bg-[#a8dfc9]'],
                ['Pendapatan', 'Rp '.number_format($netRevenue, 0, ',', '.'), $salesChange, 'wallet', 'bg-[#8fdeb5]'],
            ] as [$label, $value, $change, $icon, $surface])
                <div class="relative overflow-hidden rounded-2xl {{ $surface }} p-4 text-[#142d4e] shadow-lg shadow-emerald-900/10">
                    <div class="absolute -right-6 -top-8 h-24 w-24 rounded-full bg-white/30"></div>
                    <div class="flex items-start justify-between">
                        <div><p class="text-xs font-semibold text-[#355b54]">{{ $label }}</p><p class="mt-2 text-xl font-black text-[#142d4e]">{{ $value }}</p></div>
                        <span class="relative grid h-10 w-10 place-items-center rounded-lg bg-[#e7f7f0] text-sm font-black text-[#0d766d]">{{ strtoupper(substr($icon, 0, 1)) }}</span>
                    </div>
                    @if($change !== null)
                        <p class="mt-3 text-[10px] font-bold"><span class="rounded-full bg-[#e7f7f0] px-2 py-1 text-[#0d766d]">{{ $change > 0 ? '+' : '' }}{{ number_format($change, 1, ',', '.') }}%</span> <span class="font-normal text-[#52776b]">dibanding periode sebelumnya</span></p>
                    @else
                        <p class="mt-3 text-[10px] text-[#52776b]">Belum ada data pembanding</p>
                    @endif
                </div>
            @endforeach
        </div>

        @if($lowStockCount > 0 || $outOfStockCount > 0)
            <section class="rounded-xl border border-[#b4ebd2] bg-[#e7f7f0] p-5" aria-labelledby="inventory-alert-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="inventory-alert-title" class="text-sm font-black text-[#142d4e]">Peringatan Persediaan</h2>
                        <p class="mt-1 text-xs text-[#355b54]">Ada produk yang perlu diperiksa atau segera di-restock.</p>
                    </div>
                <a href="{{ route('inventory.index', ['status' => 'low']) }}" class="rounded-lg bg-[#0d9488] px-3 py-2 text-xs font-bold text-white hover:bg-[#0d766d]">Buka Inventory →</a>
                </div>
                <div class="mt-4 flex flex-wrap gap-2 text-xs font-bold">
                    @if($lowStockCount > 0)
                    <span class="rounded-full bg-[#d8f6e8] px-3 py-1.5 text-[#0d766d]">{{ $lowStockCount }} produk menipis</span>
                    @endif
                    @if($outOfStockCount > 0)
                        <a href="{{ route('inventory.index', ['status' => 'out']) }}" class="rounded-full bg-red-100 px-3 py-1.5 text-red-800">{{ $outOfStockCount }} produk habis</a>
                    @endif
                </div>
                @if($lowStockProducts->isNotEmpty())
                    <div class="mt-4 divide-y divide-[#b4ebd2]">
                        @foreach($lowStockProducts as $product)
                            <div class="flex items-center justify-between gap-4 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-[#142d4e]">{{ $product->name }}</p>
                                    <p class="mt-0.5 text-[10px] text-[#52776b]">{{ $product->sku ?: 'Tanpa SKU' }} · Minimum {{ number_format($product->minimum_stock, 0, ',', '.') }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-black text-amber-900">{{ number_format($product->stock, 0, ',', '.') }} tersisa</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        <div class="grid grid-cols-1 gap-5 {{ auth()->user()->role?->slug === 'tenant-owner' ? 'xl:grid-cols-[2fr_1fr]' : '' }}">
            <div class="rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-black text-[#142d4e]">Grafik Penjualan</h2>
                    <div class="flex gap-1 text-[10px] font-bold">
                        @foreach([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari', 365 => '1 Tahun'] as $days => $label)
                            <a href="{{ route('dashboard', ['period' => $days, 'from' => $dateFrom, 'to' => $dateTo]) }}" class="rounded-md px-2 py-1.5 {{ $period === $days ? 'bg-[#0d9488] text-white' : 'bg-[#e7f7f0] text-[#355b54]' }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
                @if(array_sum($chartValues) > 0)
                    @php($maxChartValue = max($chartValues) ?: 1)
                    <div class="mt-5 flex h-44 items-end gap-3 border-b border-l border-[#8fbeaa] px-3 pb-3">
                        @foreach($chartValues as $value)
                            <div class="flex-1 rounded-t-md bg-gradient-to-t from-[#0d766d] to-[#85dbb7]" style="height: {{ max(4, ($value / $maxChartValue) * 100) }}%" title="Rp {{ number_format($value, 0, ',', '.') }}"></div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between overflow-hidden text-[9px] text-[#52776b]">
                        @foreach($chartLabels as $label)<span class="whitespace-nowrap">{{ $label }}</span>@endforeach
                    </div>
                @else
                    <div class="mt-5 grid h-44 place-items-center rounded-lg border border-dashed border-[#8fbeaa] bg-[#e7f7f0] text-xs text-[#52776b]">Belum ada data penjualan pada periode ini.</div>
                @endif
            </div>

            @if(auth()->user()->role?->slug === 'tenant-owner')
                <div class="space-y-4">
                    <div class="rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-black">Status Langganan</h2>
                            <span class="rounded-full px-2 py-1 text-[9px] font-bold {{ $subscriptionActive ? 'bg-[#d8f6e8] text-[#0d766d]' : 'bg-[#e7f7f0] text-[#52776b]' }}">
                                {{ $subscriptionActive ? 'Langganan aktif' : 'Belum berlangganan' }}
                            </span>
                        </div>
                        <div class="mt-3 rounded-xl bg-[#a8dfc9] p-4 text-[#142d4e]">
                            @if($subscriptionActive)
                                <p class="text-xs font-bold">Paket {{ $activePlanName ?? 'langganan' }} aktif</p>
                                <p class="mt-2 text-sm font-semibold text-[#355b54]">Aktif sampai {{ $subscriptionEndsAt->format('d M Y') }}</p>
                            @elseif($subscriptionEndsAt)
                                <p class="text-xs font-bold">Masa langganan telah berakhir</p>
                                <p class="mt-2 text-sm font-semibold text-[#355b54]">Berakhir pada {{ $subscriptionEndsAt->format('d M Y') }}</p>
                            @else
                                <p class="text-xs font-bold">Belum ada paket aktif</p>
                                <p class="mt-2 text-sm font-semibold text-[#355b54]">Pilih paket untuk melihat opsi berlangganan</p>
                            @endif
                            <a href="{{ route('subscription.index') }}" class="mt-3 inline-block rounded-lg bg-[#e7f7f0] px-3 py-2 text-[10px] font-bold text-[#142d4e] hover:bg-[#d8f6e8]">{{ $subscriptionActive ? 'Kelola Paket →' : 'Lihat Paket →' }}</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
            <div class="rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="text-sm font-black text-[#142d4e]">Produk Terlaris</h2><a href="{{ route('products.index') }}" class="text-[10px] font-bold text-[#0d766d]">Lihat Semua →</a></div>
                <div class="mt-4 space-y-3">
                    @forelse($topProducts as $index => $product)
                        <div class="flex items-center gap-3"><span class="w-4 text-xs font-bold text-[#52776b]">{{ $index + 1 }}</span><span class="grid h-9 w-9 place-items-center rounded-lg bg-[#d8f6e8] text-[#0d766d]">P</span><div class="min-w-0 flex-1"><p class="truncate text-xs font-bold text-[#142d4e]">{{ $product->product_name }}</p><div class="mt-1 h-1.5 rounded-full bg-[#e7f7f0]"><div class="h-1.5 rounded-full bg-[#0d9488]" style="width: {{ min(100, 35 + $index * 13) }}%"></div></div></div><span class="text-[10px] text-[#52776b]">{{ $product->sold_quantity }} unit</span></div>
                    @empty
                        <p class="py-8 text-center text-xs text-[#52776b]">Belum ada data produk.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="text-sm font-black text-[#142d4e]">Transaksi Terbaru</h2><a href="{{ route('transactions.index') }}" class="text-[10px] font-bold text-[#0d766d]">Lihat Semua →</a></div>
                <div class="mt-3 overflow-x-auto"><table class="w-full text-[10px]"><thead class="text-[#52776b]"><tr><th class="pb-2 text-left">Invoice</th><th class="pb-2 text-left">Waktu</th><th class="pb-2 text-right">Total</th></tr></thead><tbody>@forelse($recentTransactions as $transaction)<tr class="border-t border-[#b4ebd2]"><td class="py-3 font-bold text-[#0d766d]">{{ $transaction->invoice_number }}</td><td class="py-3 text-[#355b54]">{{ $transaction->created_at->format('d/m H:i') }}</td><td class="py-3 text-right font-bold text-[#142d4e]">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="3" class="py-8 text-center text-[#52776b]">Belum ada transaksi.</td></tr>@endforelse</tbody></table></div>
            </div>

            <div class="rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-5 shadow-sm">
                <div class="flex items-center justify-between"><h2 class="text-sm font-black text-[#142d4e]">Aktivitas Terbaru</h2><a href="{{ route('transactions.index') }}" class="text-[10px] font-bold text-[#0d766d]">Lihat Semua →</a></div>
                <div class="mt-4 space-y-4">
                    @forelse($recentTransactions as $transaction)
                        <div class="flex gap-3"><span class="mt-1 h-2.5 w-2.5 rounded-full bg-[#0d9488]"></span><div><p class="text-[10px] font-semibold text-[#355b54]">Transaksi {{ $transaction->invoice_number }} berhasil diproses.</p><p class="mt-1 text-[9px] text-[#52776b]">{{ $transaction->created_at->diffForHumans() }}</p></div></div>
                    @empty
                        <p class="py-8 text-center text-xs text-[#52776b]">Belum ada aktivitas terbaru.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="grid gap-4 rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-4 lg:grid-cols-[1fr_1fr]">
            <div>
                <p class="mb-3 text-xs font-black text-[#142d4e]"><span class="mr-2 rounded-full bg-[#0d9488] px-2 py-1 text-white">✓</span>Kesehatan Sistem</p>
                <div class="grid grid-cols-2 gap-2 text-[10px] sm:grid-cols-4"><span class="rounded-lg border border-[#8fbeaa] bg-[#e7f7f0] px-3 py-2 text-center font-semibold text-[#355b54]">Server <b class="text-[#0d766d]">Aktif</b></span><span class="rounded-lg border border-[#8fbeaa] bg-[#e7f7f0] px-3 py-2 text-center font-semibold text-[#355b54]">Database <b class="text-[#0d766d]">Aktif</b></span><span class="rounded-lg border border-[#8fbeaa] bg-[#e7f7f0] px-3 py-2 text-center font-semibold text-[#355b54]">API <b class="text-[#0d766d]">Aktif</b></span><span class="rounded-lg border border-[#8fbeaa] bg-[#e7f7f0] px-3 py-2 text-center font-semibold text-[#355b54]">Gateway <b class="text-[#0d766d]">Aktif</b></span></div>
            </div>
            <div class="relative flex items-center justify-between rounded-xl bg-[#e7f7f0] px-5" x-data="{ helpOpen:false }">
                <div><p class="text-xs font-black text-[#142d4e]">Butuh Bantuan?</p><p class="mt-1 text-[10px] text-[#52776b]">Pusat bantuan Bless POS</p></div>
                <button type="button" @click="helpOpen=!helpOpen" :aria-expanded="helpOpen.toString()" class="rounded-lg bg-[#0d9488] px-4 py-2 text-[10px] font-bold text-white hover:bg-[#0d766d]">Chat Sekarang →</button>
                <div x-show="helpOpen" x-cloak @click.outside="helpOpen=false" class="absolute bottom-14 right-3 z-20 w-72 rounded-xl border border-[#8fbeaa] bg-[#c2efdd] p-4 text-left shadow-xl">
                    <p class="text-sm font-black text-[#142d4e]">Pusat Bantuan</p>
                    @if(config('services.blesspos_support_whatsapp'))
                        <p class="mt-2 text-xs leading-5 text-[#355b54]">Hubungi tim support melalui WhatsApp.</p>
                        <a target="_blank" rel="noopener noreferrer" href="https://wa.me/{{ preg_replace('/\D+/', '', config('services.blesspos_support_whatsapp')) }}?text={{ rawurlencode('Halo Bless POS, saya membutuhkan bantuan.') }}" class="mt-3 inline-block rounded-lg bg-[#0d9488] px-3 py-2 text-xs font-bold text-white">Buka WhatsApp</a>
                    @else
                        <p class="mt-2 text-xs leading-5 text-[#355b54]">Nomor WhatsApp support belum dikonfigurasi. Admin dapat mengaturnya melalui variabel BLESSPOS_SUPPORT_WHATSAPP.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
