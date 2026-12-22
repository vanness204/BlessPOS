<x-app-layout>
    @php($isTenantOwner = auth()->user()->role?->slug === 'tenant-owner')
    <x-slot name="header"><div><p class="text-sm text-slate-500">Fitur Tambahan Bless POS</p><h1 class="text-2xl font-black text-slate-900">Program Loyalitas</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
    @if(!$isTenantOwner && $tenants->count() > 1)
        <form method="GET" action="{{ route('loyalty.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
            <label class="text-sm font-semibold text-slate-600">Tenant yang dikelola
                <select name="tenant_id" class="mt-1 min-w-64 rounded-lg border-slate-300">
                    @foreach($tenants as $tenant)<option value="{{ $tenant->id }}" @selected((int) $tenantId === (int) $tenant->id)>{{ $tenant->name }}</option>@endforeach
                </select>
            </label>
            <button class="rounded-lg bg-violet-700 px-4 py-2 text-sm font-semibold text-white">Pilih tenant</button>
        </form>
    @endif
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('loyalty.store') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            @if(!$isTenantOwner)<input type="hidden" name="tenant_id" value="{{ $tenantId }}">@endif
            <h2 class="mb-4 font-bold">Tambah Program</h2>
            <div class="space-y-3">
                <input name="name" value="{{ old('name') }}" required maxlength="150" placeholder="Nama program" class="w-full rounded-lg border-slate-300">
                <label class="block text-xs font-semibold text-slate-600">Belanja untuk mendapatkan poin (Rp)
                    <input name="spend_amount" type="number" min="1" value="{{ old('spend_amount', 10000) }}" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block text-xs font-semibold text-slate-600">Jumlah poin yang didapat
                    <input name="points_earned" type="number" min="1" value="{{ old('points_earned', 1) }}" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block text-xs font-semibold text-slate-600">Poin untuk ditukar
                    <input name="reward_points" type="number" min="1" value="{{ old('reward_points', 100) }}" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block text-xs font-semibold text-slate-600">Nilai reward (Rp)
                    <input name="reward_amount" type="number" min="1" value="{{ old('reward_amount', 10000) }}" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
            </div>
            <button class="mt-4 w-full rounded-lg bg-violet-700 px-4 py-2.5 font-semibold text-white">Simpan Program</button>
        </form>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Program</th><th class="px-5 py-3">Perolehan Poin</th><th class="px-5 py-3">Penukaran Reward</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Aksi</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($programs as $program)
                            <tr>
                                <td class="px-5 py-4 font-semibold">{{ $program->name }}</td>
                                <td class="px-5 py-4">{{ $program->points_earned }} poin / Rp {{ number_format($program->spend_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">{{ number_format($program->reward_points, 0, ',', '.') }} poin → Rp {{ number_format($program->reward_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $program->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $program->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <details>
                                            <summary class="cursor-pointer rounded-lg bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-700">Edit</summary>
                                            <form method="POST" action="{{ route('loyalty.update', $program->id) }}" class="mt-2 min-w-64 space-y-2 rounded-lg border bg-white p-3 shadow-sm">
                                                @csrf @method('PUT')
                                                @if(!$isTenantOwner)<input type="hidden" name="tenant_id" value="{{ $tenantId }}">@endif
                                                <input name="name" value="{{ $program->name }}" required maxlength="150" class="w-full rounded-lg border-slate-300 text-sm">
                                                <label class="block text-xs text-slate-600">Belanja minimum (Rp)<input name="spend_amount" type="number" min="1" value="{{ $program->spend_amount }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                                                <label class="block text-xs text-slate-600">Poin didapat<input name="points_earned" type="number" min="1" value="{{ $program->points_earned }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                                                <label class="block text-xs text-slate-600">Poin penukaran<input name="reward_points" type="number" min="1" value="{{ $program->reward_points }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                                                <label class="block text-xs text-slate-600">Nilai reward (Rp)<input name="reward_amount" type="number" min="1" value="{{ $program->reward_amount }}" required class="mt-1 w-full rounded-lg border-slate-300 text-sm"></label>
                                                <button class="rounded-lg bg-violet-700 px-3 py-2 text-xs font-semibold text-white">Simpan perubahan</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('loyalty.status', $program->id) }}">
                                            @csrf @method('PATCH')
                                            @if(!$isTenantOwner)<input type="hidden" name="tenant_id" value="{{ $tenantId }}">@endif
                                            <input type="hidden" name="is_active" value="{{ $program->is_active ? 0 : 1 }}">
                                            <button class="rounded-lg px-3 py-2 text-xs font-semibold {{ $program->is_active ? 'bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                {{ $program->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada program loyalitas. Tambahkan program pertama Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $programs->links() }}</div>
        </div>
    </div>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b px-5 py-4">
            <h2 class="font-bold">Saldo dan Penyesuaian Poin</h2>
            <p class="mt-1 text-xs text-slate-500">Penambahan atau pengurangan dicatat beserta alasan dan akun pengelola.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Saldo poin</th><th class="px-5 py-3">Penyesuaian manual</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($customers as $customer)
                        <tr>
                            <td class="px-5 py-4 font-semibold">{{ $customer->name }}</td>
                            <td class="px-5 py-4">{{ number_format($customer->points_balance) }} poin</td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('loyalty.points.adjust', $customer->id) }}" class="flex min-w-[36rem] flex-wrap items-end gap-2">
                                    @csrf
                                    @if(!$isTenantOwner)<input type="hidden" name="tenant_id" value="{{ $tenantId }}">@endif
                                    <label class="text-xs text-slate-600">Aksi
                                        <select name="adjustment" required class="mt-1 rounded-lg border-slate-300 text-sm">
                                            <option value="add">Tambah</option>
                                            <option value="deduct">Kurangi</option>
                                        </select>
                                    </label>
                                    <label class="text-xs text-slate-600">Jumlah
                                        <input name="points" type="number" min="1" max="2147483647" required class="mt-1 w-28 rounded-lg border-slate-300 text-sm">
                                    </label>
                                    <label class="min-w-48 flex-1 text-xs text-slate-600">Alasan
                                        <input name="note" maxlength="255" required placeholder="Contoh: koreksi poin" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                                    </label>
                                    <button class="rounded-lg bg-violet-700 px-3 py-2 text-xs font-semibold text-white">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-8 text-center text-slate-400">Belum ada pelanggan di tenant ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b px-5 py-4"><h2 class="font-bold">Riwayat Poin</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Jenis</th><th class="px-5 py-3">Poin</th><th class="px-5 py-3">Catatan</th><th class="px-5 py-3">Pengelola</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($pointTransactions as $pointTransaction)
                        <tr>
                            <td class="px-5 py-4">{{ $pointTransaction->created_at }}</td>
                            <td class="px-5 py-4">{{ $pointTransaction->customer_name }}</td>
                            <td class="px-5 py-4">{{ $pointTransaction->type === 'earned' ? 'Poin didapat' : 'Poin ditukar' }}</td>
                            <td class="px-5 py-4">{{ number_format($pointTransaction->points) }}</td>
                            <td class="px-5 py-4">{{ $pointTransaction->note ?: ($pointTransaction->type === 'earned' ? 'Transaksi POS' : 'Penukaran di POS') }}</td>
                            <td class="px-5 py-4">{{ $pointTransaction->administrator_name ?: 'Kasir / POS' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat poin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $pointTransactions->links() }}</div>
    </section>
</x-app-layout>
