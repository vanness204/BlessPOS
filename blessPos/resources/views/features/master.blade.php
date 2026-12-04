<x-app-layout>
    <x-slot name="header"><div><p class="text-xs text-slate-500">Data dasar bisnis</p><h1 class="text-xl font-black text-slate-900">Master Data</h1></div></x-slot>
    <div class="grid gap-5 lg:grid-cols-3">
        <a href="{{ route('products.index') }}" class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Produk & Kategori</p><p class="mt-2 text-2xl font-black text-violet-800">Kelola Produk</p></a>
        <a href="{{ route('suppliers.index') }}" class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Data mitra</p><p class="mt-2 text-2xl font-black text-violet-800">Supplier</p></a>
        <a href="{{ route('tenants.index') }}" class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs text-slate-500">Unit bisnis</p><p class="mt-2 text-2xl font-black text-violet-800">Tenant</p></a>
    </div>
    <div class="mt-5 overflow-hidden rounded-xl border bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs text-slate-500"><tr><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Jumlah Produk</th><th class="px-5 py-3">Status</th></tr></thead><tbody class="divide-y">@forelse($categories as $category)<tr><td class="px-5 py-4 font-bold">{{ $category->name }}</td><td class="px-5 py-4">{{ $category->products_count }}</td><td class="px-5 py-4">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</td></tr>@empty<tr><td colspan="3" class="px-5 py-10 text-center text-slate-400">Belum ada kategori.</td></tr>@endforelse</tbody></table><div class="p-4">{{ $categories->links() }}</div></div>
</x-app-layout>
