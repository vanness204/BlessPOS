<x-app-layout>
    <x-slot name="header"><div><p class="text-xs text-slate-500">Pengadaan barang</p><h1 class="text-xl font-black text-slate-900">Pembelian dan Gudang</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <p class="mb-4 text-sm text-slate-500">Tenant aktif: <strong>{{ $tenantName }}</strong></p>
    <div class="grid gap-6 xl:grid-cols-[340px_1fr]">
        <div class="space-y-6">
            <form method="POST" action="{{ route('warehouses.store') }}" class="rounded-2xl border bg-white p-5">
                @csrf
                <h2 class="mb-4 font-bold">Tambah Gudang</h2>
                <div class="space-y-3">
                    <input name="code" value="{{ old('code') }}" required maxlength="50" placeholder="Kode gudang" class="w-full rounded-lg border-slate-300">
                    <input name="name" value="{{ old('name') }}" required maxlength="150" placeholder="Nama gudang" class="w-full rounded-lg border-slate-300">
                    <textarea name="address" maxlength="2000" placeholder="Alamat (opsional)" class="w-full rounded-lg border-slate-300">{{ old('address') }}</textarea>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" class="rounded border-slate-300"> Jadikan gudang default</label>
                </div>
                <button class="mt-4 w-full rounded-lg bg-slate-900 py-2.5 font-semibold text-white">Simpan Gudang</button>
                <div class="mt-4 border-t pt-3">
                    <p class="mb-2 text-xs font-semibold text-slate-500">Gudang tersedia</p>
                    @forelse($warehouses as $warehouse)
                        <p class="text-sm">{{ $warehouse->name }} <span class="text-slate-500">({{ $warehouse->code }}){{ $warehouse->is_default ? ' • Default' : '' }}</span></p>
                    @empty
                        <p class="text-sm text-amber-700">Tambahkan gudang sebelum membuat pembelian.</p>
                    @endforelse
                </div>
            </form>

            <form method="POST" action="{{ route('purchases.store') }}" class="rounded-2xl border bg-white p-5">
                @csrf
                <h2 class="mb-4 font-bold">Catat Pembelian</h2>
                <div class="space-y-3">
                    <select name="supplier_id" required class="w-full rounded-lg border-slate-300">
                        <option value="">Pilih supplier</option>
                        @foreach($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>@endforeach
                    </select>
                    <select name="warehouse_id" required class="w-full rounded-lg border-slate-300">
                        <option value="">Pilih gudang</option>
                        @foreach($warehouses as $warehouse)<option value="{{ $warehouse->id }}" @selected(old('warehouse_id') == $warehouse->id)>{{ $warehouse->name }}</option>@endforeach
                    </select>
                    <select name="product_id" required class="w-full rounded-lg border-slate-300">
                        <option value="">Pilih produk</option>
                        @foreach($products as $product)<option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} · stok {{ $product->stock }}</option>@endforeach
                    </select>
                    <input name="quantity" type="number" min="1" step="1" value="{{ old('quantity', 1) }}" required placeholder="Jumlah" class="w-full rounded-lg border-slate-300">
                    <input name="unit_cost" type="number" min="0" step="0.01" value="{{ old('unit_cost') }}" required placeholder="Harga modal per unit" class="w-full rounded-lg border-slate-300">
                    <input name="purchase_date" type="date" value="{{ old('purchase_date', now()->toDateString()) }}" required class="w-full rounded-lg border-slate-300">
                    <textarea name="notes" maxlength="2000" placeholder="Catatan" class="w-full rounded-lg border-slate-300">{{ old('notes') }}</textarea>
                </div>
                <button @disabled($suppliers->isEmpty() || $warehouses->isEmpty() || $products->isEmpty()) class="mt-4 w-full rounded-lg bg-violet-700 py-2.5 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Simpan Pembelian</button>
            </form>
        </div>
        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Nomor</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Supplier</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($purchases as $purchase)
                        <tr>
                            <td class="px-5 py-4 font-semibold">{{ $purchase->purchase_number }}</td>
                            <td class="px-5 py-4">{{ $purchase->purchase_date }}</td>
                            <td class="px-5 py-4">{{ $purchase->supplier_name }}</td>
                            <td class="px-5 py-4">Rp {{ number_format($purchase->total_amount, 0, ',', '.') }}</td>
                            <td class="px-5 py-4">{{ $purchase->status === 'received' ? 'Diterima' : ucfirst($purchase->status) }}</td>
                            <td class="px-5 py-4">
                                @if($purchase->status !== 'received')
                                    <form method="POST" action="{{ route('purchases.receive', $purchase->id) }}" onsubmit="return confirm('Terima barang dan tambahkan ke stok?')">
                                        @csrf
                                        <button class="whitespace-nowrap rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Terima Barang</button>
                                    </form>
                                @else
                                    <span class="text-xs text-emerald-700">Stok diperbarui</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada pembelian.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $purchases->links() }}</div>
        </div>
    </div>
</x-app-layout>
