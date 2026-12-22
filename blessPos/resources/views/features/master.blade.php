<x-app-layout>
    <x-slot name="header"><div><p class="text-xs text-slate-500">Data dasar bisnis</p><h1 class="text-xl font-black text-slate-900">Master Data</h1></div></x-slot>
    <div class="grid gap-5 lg:grid-cols-3">
        <a href="{{ route('products.index') }}" class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Produk & Kategori</p><p class="mt-2 text-2xl font-black text-violet-800">Kelola Produk</p></a>
        <a href="{{ route('suppliers.index') }}" class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Data mitra</p><p class="mt-2 text-2xl font-black text-violet-800">Supplier</p></a>
        <a href="{{ route('tenants.index') }}" class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Unit bisnis</p><p class="mt-2 text-2xl font-black text-violet-800">Tenant</p></a>
    </div>
    <form method="POST" action="{{ route('categories.store') }}" class="mt-5 flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
        @csrf
        <label class="min-w-64 flex-1 text-sm font-medium">Kategori baru
            <input name="name" value="{{ old('name') }}" required maxlength="100" class="mt-1 w-full rounded-lg border-slate-300" placeholder="Contoh: Makanan">
        </label>
        <label class="min-w-64 text-sm font-medium">Kategori induk (opsional)
            <select name="parent_id" class="mt-1 w-full rounded-lg border-slate-300">
                <option value="">Tidak ada / kategori utama</option>
                @foreach($categoryOptions as $option)
                    <option value="{{ $option->id }}" @selected(old('parent_id') == $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded-lg bg-emerald-600 px-4 py-2.5 font-semibold text-white">Tambah Kategori</button>
        @error('name')<p class="w-full text-sm text-red-600">{{ $message }}</p>@enderror
        @error('slug')<p class="w-full text-sm text-red-600">{{ $message }}</p>@enderror
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500">
                <tr><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Jumlah Produk</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($categories as $category)
                    <tr>
                        <td class="px-5 py-4">
                            <form method="POST" action="{{ route('categories.update', $category) }}" class="flex flex-wrap gap-2">
                                @csrf
                                @method('PUT')
                                <input name="name" value="{{ $category->name }}" required maxlength="100" class="min-w-40 rounded-lg border-slate-300">
                                <select name="parent_id" class="rounded-lg border-slate-300 text-sm">
                                    <option value="">Kategori utama</option>
                                    @foreach($categoryOptions as $option)
                                        @if($option->id !== $category->id)
                                            <option value="{{ $option->id }}" @selected($category->parent_id == $option->id)>{{ $option->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <button class="text-sm font-semibold text-violet-700">Simpan</button>
                            </form>
                        </td>
                        <td class="px-5 py-4">{{ $category->products_count }}</td>
                        <td class="px-5 py-4">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="px-5 py-4 text-right">
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600" @disabled($category->products_count > 0)>Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $categories->links() }}</div>
    </div>
</x-app-layout>
