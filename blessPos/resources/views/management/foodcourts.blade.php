<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Administrasi platform</p><h1 class="text-2xl font-bold text-slate-900">Foodcourt</h1></div></x-slot>
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('foodcourts.store') }}" class="h-fit rounded-2xl border bg-white p-5">
            @csrf
            <h2 class="mb-4 font-bold">Tambah Foodcourt</h2>
            <div class="space-y-3">
                <input name="name" required placeholder="Nama foodcourt" class="w-full rounded-lg border-slate-300">
                <input name="owner_name" placeholder="Nama pemilik" class="w-full rounded-lg border-slate-300">
                <input name="email" type="email" placeholder="Email" class="w-full rounded-lg border-slate-300">
                <input name="phone" placeholder="Telepon" class="w-full rounded-lg border-slate-300">
                <textarea name="address" placeholder="Alamat" class="w-full rounded-lg border-slate-300"></textarea>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                    Aktifkan foodcourt
                </label>
            </div>
            <button class="mt-4 w-full rounded-lg bg-emerald-600 py-2.5 font-semibold text-white">Simpan Foodcourt</button>
        </form>
        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Pemilik</th>
                        <th class="px-5 py-3">Tenant</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($foodcourts as $foodcourt)
                        <tr>
                            <td class="px-5 py-4 font-semibold">{{ $foodcourt->name }}</td>
                            <td class="px-5 py-4">{{ $foodcourt->owner_name ?: '-' }}</td>
                            <td class="px-5 py-4">{{ $foodcourt->tenants_count }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full {{ $foodcourt->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }} px-2 py-1 text-xs">
                                    {{ $foodcourt->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('foodcourts.status', $foodcourt) }}" onsubmit="return confirm('Ubah status foodcourt ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $foodcourt->is_active ? 0 : 1 }}">
                                    <button class="rounded-lg px-3 py-2 text-xs font-bold {{ $foodcourt->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $foodcourt->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada foodcourt.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $foodcourts->links() }}</div>
        </div>
    </div>
</x-app-layout>
