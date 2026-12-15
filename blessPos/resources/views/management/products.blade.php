<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Katalog tenant</p><h1 class="text-2xl font-bold text-slate-900">Produk</h1></div></x-slot>
    @if(session('success'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="mb-4 font-bold">Tambah Produk</h2>
            <div class="space-y-3">
                <input name="name" value="{{ old('name') }}" required placeholder="Nama produk" class="w-full rounded-lg border-slate-300">
                <input name="sku" value="{{ old('sku') }}" placeholder="SKU" class="w-full rounded-lg border-slate-300">
                <input name="barcode" value="{{ old('barcode') }}" placeholder="Barcode" class="w-full rounded-lg border-slate-300">
                <select name="category_id" required class="w-full rounded-lg border-slate-300">
                    <option value="default:makanan" @selected(old('category_id', 'default:makanan') === 'default:makanan')>Makanan</option>
                    <option value="default:minuman" @selected(old('category_id') === 'default:minuman')>Minuman</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-3"><input name="cost_price" type="number" step="0.01" required placeholder="Harga modal" class="rounded-lg border-slate-300"><input name="selling_price" type="number" step="0.01" required placeholder="Harga jual" class="rounded-lg border-slate-300"></div>
                <div class="grid grid-cols-2 gap-3"><input name="stock" type="number" min="0" required placeholder="Stok" class="rounded-lg border-slate-300"><input name="minimum_stock" type="number" min="0" required placeholder="Stok minimum" class="rounded-lg border-slate-300"></div>
                <label class="block text-sm font-medium text-slate-700">Tanggal kedaluwarsa stok awal
                    <input name="expiry_date" type="date" value="{{ old('expiry_date') }}" class="mt-1 w-full rounded-lg border-slate-300">
                    <span class="mt-1 block text-xs font-normal text-slate-500">Tanggal ini dicatat pada batch stok awal. Kosongkan jika belum diketahui.</span>
                    @error('expiry_date')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <div>
                    <label for="image" class="mb-1 block text-sm font-medium text-slate-700">Foto produk</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full rounded-lg border border-slate-300 p-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">JPG, PNG, GIF, atau WEBP. Maksimal 2 MB.</p>
                    @error('image')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            @if($errors->any())<p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>@endif
            <button class="mt-4 w-full rounded-lg bg-emerald-600 px-4 py-2.5 font-semibold text-white">Simpan Produk</button>
        </form>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Foto</th><th class="px-5 py-3">Produk</th><th class="px-5 py-3">SKU</th><th class="px-5 py-3 text-right">Harga</th><th class="px-5 py-3 text-right">Stok</th><th class="px-5 py-3"></th></tr></thead>
            <tbody class="divide-y">
                @forelse($products as $product)
                    <tr>
                        <td class="px-5 py-4">
                            @if($product->image_path)
                                <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-12 w-12 rounded-lg object-cover">
                            @else
                                <span class="grid h-12 w-12 place-items-center rounded-lg bg-slate-100 text-xs text-slate-400">Foto</span>
                            @endif
                            <form method="POST" action="{{ route('products.image.update', $product) }}" enctype="multipart/form-data" class="mt-2">
                                @csrf @method('PUT')
                                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp" required class="block w-36 text-xs">
                                <button class="mt-1 text-xs font-semibold text-emerald-700">Unggah foto</button>
                            </form>
                        </td>
                        <td class="px-5 py-4">
                            <strong>{{ $product->name }}</strong><br>
                            <span class="text-slate-500">{{ $product->category->name ?? 'Tanpa kategori' }}</span>
                            @foreach($productBatches->get($product->id, collect()) as $batch)
                                @php($expired = $batch->expiry_date && $batch->expiry_date < today()->toDateString())
                                <span class="mt-1 block text-xs {{ $expired ? 'font-semibold text-red-700' : 'text-slate-500' }}">
                                    Exp {{ $batch->expiry_date ? \Illuminate\Support\Carbon::parse($batch->expiry_date)->format('d M Y') : '—' }} · {{ $batch->quantity_available }} unit
                                </span>
                            @endforeach
                            <details class="mt-2">
                                <summary class="cursor-pointer text-xs font-semibold text-violet-700">Edit detail</summary>
                                <form method="POST" action="{{ route('products.update', $product) }}" class="mt-3 min-w-64 space-y-2 rounded-lg bg-slate-50 p-3">
                                    @csrf @method('PUT')
                                    <input name="name" value="{{ $product->name }}" required class="w-full rounded border-slate-300 text-sm">
                                    <input name="sku" value="{{ $product->sku }}" placeholder="SKU" class="w-full rounded border-slate-300 text-sm">
                                    <input name="barcode" value="{{ $product->barcode }}" placeholder="Barcode" class="w-full rounded border-slate-300 text-sm">
                                    <select name="category_id" required class="w-full rounded border-slate-300 text-sm">
                                        @foreach($categories->where('tenant_id', $product->tenant_id) as $category)
                                            <option value="{{ $category->id }}" @selected($product->category_id == $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input name="cost_price" type="number" step="0.01" min="0" value="{{ $product->cost_price }}" required placeholder="Harga modal" class="w-full rounded border-slate-300 text-sm">
                                        <input name="selling_price" type="number" step="0.01" min="0" value="{{ $product->selling_price }}" required placeholder="Harga jual" class="w-full rounded border-slate-300 text-sm">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input name="stock" type="number" min="0" value="{{ $product->stock }}" required placeholder="Stok" class="w-full rounded border-slate-300 text-sm">
                                        <input name="minimum_stock" type="number" min="0" value="{{ $product->minimum_stock }}" required placeholder="Stok minimum" class="w-full rounded border-slate-300 text-sm">
                                    </div>
                                    <button class="rounded bg-violet-700 px-3 py-1.5 text-xs font-semibold text-white">Simpan perubahan</button>
                                </form>
                            </details>
                        </td>
                        <td class="px-5 py-4">{{ $product->sku ?: '-' }}</td>
                        <td class="px-5 py-4 text-right">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</td>
                        <td class="px-5 py-4 text-right">
                            <span class="{{ $product->stock <= $product->minimum_stock ? 'text-red-600' : '' }}">{{ $product->stock }}</span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                                @csrf @method('DELETE')
                                <button class="text-red-600">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada produk.</td></tr>
                @endforelse
            </tbody></table>
            <div class="p-4">{{ $products->links() }}</div>
        </div>
    </div>
</x-app-layout>
