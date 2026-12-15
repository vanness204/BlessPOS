<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs text-slate-500">Stok dan persediaan</p>
            <h1 class="text-xl font-black text-slate-900">Inventory</h1>
            <p class="mt-1 text-xs text-slate-500">Pantau stok, batas minimum, dan produk yang perlu segera di-restock.</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-3">
            <a href="{{ route('inventory.index', ['status' => 'low', 'q' => $filters['q'] ?? null]) }}" class="rounded-xl border border-amber-200 bg-amber-50 p-4 transition hover:border-amber-300">
                <p class="text-xs font-semibold text-amber-800">Stok Menipis</p>
                <p class="mt-2 text-2xl font-black text-amber-950">{{ number_format($lowStockCount) }}</p>
                <p class="mt-1 text-[11px] text-amber-700">Stok di atas nol dan sudah mencapai batas minimum</p>
            </a>
            <a href="{{ route('inventory.index', ['status' => 'out', 'q' => $filters['q'] ?? null]) }}" class="rounded-xl border border-red-200 bg-red-50 p-4 transition hover:border-red-300">
                <p class="text-xs font-semibold text-red-800">Stok Habis</p>
                <p class="mt-2 text-2xl font-black text-red-950">{{ number_format($outOfStockCount) }}</p>
                <p class="mt-1 text-[11px] text-red-700">Produk aktif dengan stok nol atau kurang</p>
            </a>
            <a href="{{ route('inventory.index', ['status' => 'sufficient', 'q' => $filters['q'] ?? null]) }}" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 transition hover:border-emerald-300">
                <p class="text-xs font-semibold text-emerald-800">Stok Cukup</p>
                <p class="mt-2 text-2xl font-black text-emerald-950">{{ number_format($sufficientStockCount) }}</p>
                <p class="mt-1 text-[11px] text-emerald-700">Produk aktif di atas batas minimum</p>
            </a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <form method="GET" action="{{ route('inventory.index') }}" class="grid gap-3 md:grid-cols-[1fr_220px_auto_auto]">
                <label class="text-xs font-semibold text-slate-600">
                    Cari produk
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Nama, SKU, atau barcode" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                </label>
                <label class="text-xs font-semibold text-slate-600">
                    Status stok
                    <select name="status" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>Semua status</option>
                        <option value="low" @selected(($filters['status'] ?? '') === 'low')>Stok menipis</option>
                        <option value="out" @selected(($filters['status'] ?? '') === 'out')>Stok habis</option>
                        <option value="sufficient" @selected(($filters['status'] ?? '') === 'sufficient')>Stok cukup</option>
                    </select>
                </label>
                <button type="submit" class="self-end rounded-lg bg-violet-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-violet-800">Terapkan Filter</button>
                <a href="{{ route('inventory.index') }}" class="self-end rounded-lg border border-slate-300 px-5 py-2.5 text-center text-xs font-bold text-slate-600 hover:bg-slate-50">Reset</a>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-slate-900">Daftar Persediaan</h2>
                    <p class="mt-1 text-xs text-slate-500">{{ $products->total() }} produk ditemukan</p>
                </div>
                <a href="{{ route('products.index') }}" class="text-xs font-bold text-violet-700 hover:text-violet-900">Kelola Produk →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Produk</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3 text-right">Stok Saat Ini</th>
                            <th class="px-5 py-3 text-right">Stok Minimum</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Tanggal Kedaluwarsa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                            @php
                                $isOutOfStock = $product->stock <= 0;
                                $isLowStock = ! $isOutOfStock && $product->minimum_stock > 0 && $product->stock <= $product->minimum_stock;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                    <p class="mt-1 text-[11px] text-slate-500">{{ $product->sku ?: ($product->barcode ?: 'Tanpa SKU/barcode') }}</p>
                                </td>
                                <td class="px-5 py-4 text-slate-600">{{ $product->category->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-right font-bold tabular-nums {{ $isOutOfStock || $isLowStock ? 'text-red-700' : 'text-slate-800' }}">{{ number_format($product->stock, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right tabular-nums text-slate-600">{{ number_format($product->minimum_stock, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">
                                    @if($isOutOfStock)
                                        <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-[10px] font-bold text-red-700">Habis</span>
                                    @elseif($isLowStock)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold text-amber-800">Menipis</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-700">Cukup</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $batches = $productBatches->get($product->id, collect());
                                    @endphp
                                    @if($batches->isEmpty())
                                        <span class="text-xs text-slate-400">Tidak ada data batch</span>
                                    @else
                                        @foreach($batches as $batch)
                                        @php
                                            $expired = $batch->expiry_date && $batch->expiry_date < today()->toDateString();
                                            $nearExpiry = $batch->expiry_date && !$expired && $batch->expiry_date <= today()->addDays(30)->toDateString();
                                        @endphp
                                        <p class="whitespace-nowrap {{ $expired ? 'font-bold text-red-700' : ($nearExpiry ? 'font-semibold text-amber-700' : 'text-slate-600') }}">
                                            {{ $batch->expiry_date ? \Illuminate\Support\Carbon::parse($batch->expiry_date)->format('d M Y') : 'Tanpa tanggal' }}
                                            · {{ $batch->quantity_available }}
                                            {{ $expired ? '· Kedaluwarsa' : ($nearExpiry ? '· Segera kedaluwarsa' : '') }}
                                        </p>
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <p class="font-semibold text-slate-600">Tidak ada produk yang sesuai.</p>
                                    <p class="mt-1 text-xs text-slate-400">Coba ubah kata kunci atau filter status stok.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-4">{{ $products->links() }}</div>
        </div>
    </div>
</x-app-layout>
