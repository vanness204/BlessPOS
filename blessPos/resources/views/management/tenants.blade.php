<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Pengelolaan foodcourt</p>
            <h1 class="text-2xl font-bold text-slate-900">Tenant</h1>
        </div>
    </x-slot>

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('tenants.store') }}" class="h-fit rounded-2xl border bg-white p-5">
            @csrf
            <h2 class="mb-4 font-bold">Tambah Tenant</h2>
            <div class="space-y-3">
                <select name="foodcourt_id" required class="w-full rounded-lg border-slate-300">
                    @foreach($foodcourts as $foodcourt)
                        <option value="{{ $foodcourt->id }}">{{ $foodcourt->name }}</option>
                    @endforeach
                </select>
                <input name="name" required value="{{ old('name') }}" placeholder="Nama tenant" class="w-full rounded-lg border-slate-300">
                <input name="owner_name" value="{{ old('owner_name') }}" placeholder="Nama pemilik" class="w-full rounded-lg border-slate-300">
                <input name="email" type="email" value="{{ old('email') }}" placeholder="Email" class="w-full rounded-lg border-slate-300">
                <input name="phone" value="{{ old('phone') }}" placeholder="Telepon" class="w-full rounded-lg border-slate-300">
            </div>
            <button class="mt-4 w-full rounded-lg bg-emerald-600 py-2.5 font-semibold text-white">Simpan Tenant</button>
        </form>

        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Tenant</th>
                        <th class="px-5 py-3">Foodcourt</th>
                        <th class="px-5 py-3">Kontak</th>
                        <th class="px-5 py-3">Akun Login</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($tenants as $tenant)
                        <tr>
                            <td class="px-5 py-4 font-semibold">{{ $tenant->name }}</td>
                            <td class="px-5 py-4">{{ $tenant->foodcourt->name ?? '-' }}</td>
                            <td class="px-5 py-4">{{ $tenant->phone ?: '-' }}</td>
                            <td class="px-5 py-4">
                                <div class="space-y-1">
                                    @forelse($tenant->users as $tenantUser)
                                        <p class="text-xs {{ $tenantUser->is_active ? 'text-slate-700' : 'text-red-600' }}">
                                            {{ $tenantUser->username ?: $tenantUser->email }} · {{ $tenantUser->email }}
                                            @unless($tenantUser->is_active)
                                                <span>(nonaktif)</span>
                                            @endunless
                                        </p>
                                    @empty
                                        <p class="text-xs text-slate-400">Belum ada akun</p>
                                    @endforelse
                                </div>
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-xs font-semibold text-emerald-700">
                                        Tambah akun login
                                    </summary>
                                    <form method="POST" action="{{ route('tenants.users.store', $tenant) }}" class="mt-3 min-w-56 space-y-2">
                                        @csrf
                                        <input name="name" required placeholder="Nama pengguna" class="w-full rounded-lg border-slate-300 text-xs">
                                        <input name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_-]+" autocomplete="username" placeholder="Username login" class="w-full rounded-lg border-slate-300 text-xs">
                                        <input name="email" type="email" required placeholder="Email login" class="w-full rounded-lg border-slate-300 text-xs">
                                        <input name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Password (min. 8 karakter)" class="w-full rounded-lg border-slate-300 text-xs">
                                        <input name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ulangi password" class="w-full rounded-lg border-slate-300 text-xs">
                                        <button class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">
                                            Buat akun tenant
                                        </button>
                                    </form>
                                </details>
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full {{ $tenant->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }} px-2 py-1 text-xs">
                                    {{ $tenant->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('tenants.status', $tenant) }}" onsubmit="return confirm('Ubah status tenant ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $tenant->is_active ? 0 : 1 }}">
                                    <button class="rounded-lg px-3 py-2 text-xs font-bold {{ $tenant->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $tenant->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada tenant.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $tenants->links() }}</div>
        </div>
    </div>
</x-app-layout>
