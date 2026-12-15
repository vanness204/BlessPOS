<x-app-layout>
    <x-slot name="header"><div><p class="text-xs text-slate-500">Pengadaan barang</p><h1 class="text-xl font-black text-slate-900">Retur ke Supplier</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
    <div class="grid gap-6 xl:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('supplier-returns.store') }}" class="h-fit rounded-2xl border bg-white p-5">
            @csrf
            <h2 class="mb-4 font-bold">Catat Retur Barang</h2>
            <div class="space-y-3">
                <select name="supplier_id" required class="w-full rounded-lg border-slate-300">
                    <option value="">Pilih supplier</option>
                    @foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->name }}</option>@endforeach
                </select>
                <select name="stock_source" required class="w-full rounded-lg border-slate-300">
                    <option value="">Pilih produk atau batch</option>
                    @foreach($products as $product)
                        @php
                            $batchTracked = $batches->where('product_id', $product->id)->sum('quantity_available');
                            $openingStock = max(0, $product->stock - $batchTracked);
                        @endphp
                        @if($openingStock > 0)
                            <option value="product:{{ $product->id }}">{{ $product->name }} · stok tanpa batch {{ $openingStock }}</option>
                        @endif
                    @endforeach
                    @foreach($batches as $batch)
                        <option value="batch:{{ $batch->id }}">{{ $batch->product_name }} · batch {{ $batch->expiry_date ?: 'tanpa tanggal expired' }} · stok {{ $batch->quantity_available }}</option>
                    @endforeach
                </select>
                <input name="quantity" type="number" min="1" value="{{ old('quantity', 1) }}" required placeholder="Jumlah barang" class="w-full rounded-lg border-slate-300">
                <input name="returned_at" type="date" value="{{ old('returned_at', now()->toDateString()) }}" required class="w-full rounded-lg border-slate-300">
                <input name="expiry_date" type="date" value="{{ old('expiry_date') }}" class="w-full rounded-lg border-slate-300">
                <input name="reason" value="{{ old('reason') }}" maxlength="255" required placeholder="Alasan retur (rusak, mendekati expired, dll.)" class="w-full rounded-lg border-slate-300">
                <textarea name="notes" maxlength="2000" placeholder="Keterangan tambahan" class="w-full rounded-lg border-slate-300">{{ old('notes') }}</textarea>
            </div>
            <button @disabled($suppliers->isEmpty() || ($products->isEmpty() && $batches->isEmpty())) class="mt-4 w-full rounded-lg bg-red-700 py-2.5 font-semibold text-white disabled:opacity-50">Simpan Retur</button>
        </form>
        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Nomor retur</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Supplier</th><th class="px-5 py-3">Barang</th><th class="px-5 py-3">Alasan</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($returns as $return)
                        <tr>
                            <td class="px-5 py-4 font-semibold">{{ $return->return_number }}</td>
                            <td class="px-5 py-4">{{ $return->returned_at }}</td>
                            <td class="px-5 py-4">{{ $return->supplier_name }}</td>
                            <td class="px-5 py-4">
                                @foreach($returnItems->get($return->id, collect()) as $item)
                                    <p>{{ $item->product_name }} · {{ $item->quantity }} unit{{ $item->expiry_date ? ' · expired '.$item->expiry_date : '' }}</p>
                                @endforeach
                            </td>
                            <td class="px-5 py-4">{{ $return->reason }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada riwayat retur supplier.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $returns->links() }}</div>
        </div>
    </div>
</x-app-layout>
