<x-app-layout>
    @php($isTenantOwner = auth()->user()->role?->slug === 'tenant-owner')
    <x-slot name="header"><div><p class="text-xs text-slate-500">Pelanggan dan relasi</p><h1 class="text-xl font-black text-slate-900">CRM Pelanggan</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('crm.customers.store') }}" class="h-fit rounded-2xl border bg-white p-5">
            @csrf
            <h2 class="mb-4 font-bold">Tambah Pelanggan</h2>
            <div class="space-y-3">
                @if(!$isTenantOwner)
                    <select name="tenant_id" required class="w-full rounded-lg border-slate-300">
                        <option value="">Pilih tenant</option>
                        @foreach($tenants as $tenant)<option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->name }}</option>@endforeach
                    </select>
                @endif
                <input name="name" value="{{ old('name') }}" required maxlength="180" placeholder="Nama pelanggan" class="w-full rounded-lg border-slate-300">
                <input name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="Nomor telepon" class="w-full rounded-lg border-slate-300">
                <input name="email" type="email" value="{{ old('email') }}" maxlength="255" placeholder="Email" class="w-full rounded-lg border-slate-300">
                <textarea name="address" maxlength="2000" placeholder="Alamat" class="w-full rounded-lg border-slate-300">{{ old('address') }}</textarea>
            </div>
            <button @disabled(!$isTenantOwner && $tenants->isEmpty()) class="mt-4 w-full rounded-lg bg-violet-700 px-4 py-2.5 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Simpan Pelanggan</button>
        </form>
        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Kontak</th><th class="px-5 py-3">Poin</th><th class="px-5 py-3">Alamat</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Aksi</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($customers as $customer)
                        <tr>
                            <td class="px-5 py-4">{{ $customer->code ?: '-' }}</td>
                            <td class="px-5 py-4 font-semibold">{{ $customer->name }}</td>
                            <td class="px-5 py-4">{{ $customer->phone ?: '-' }}<br><span class="text-slate-500">{{ $customer->email ?: '-' }}</span></td>
                            <td class="px-5 py-4">{{ number_format($customer->points_balance ?? 0) }}</td>
                            <td class="px-5 py-4">{{ $customer->address ?: '-' }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-2 py-1 text-xs {{ $customer->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('crm.customers.status', $customer->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $customer->is_active ? 0 : 1 }}">
                                    <button class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold {{ $customer->is_active ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $customer->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $customers->links() }}</div>
        </div>
    </div>
</x-app-layout>
