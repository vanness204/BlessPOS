<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Pengaturan admin</p>
            <h1 class="text-2xl font-bold text-slate-900">Akun Pengguna</h1>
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
    @if(session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('account-users.store') }}" class="h-fit rounded-2xl border bg-white p-5">
            @csrf
            <h2 class="mb-1 font-bold">Buat akun tenant / SPV</h2>
            <p class="mb-4 text-sm text-slate-500">Pilih hak akses untuk akun yang akan masuk ke web.</p>
            <div class="space-y-3">
                <input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Nama pengguna" class="w-full rounded-lg border-slate-300">
                <input name="username" value="{{ old('username') }}" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_-]+" autocomplete="username" placeholder="Username (huruf, angka, _ atau -)" class="w-full rounded-lg border-slate-300">
                <input name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="Email" class="w-full rounded-lg border-slate-300">
                <select name="account_role" required class="w-full rounded-lg border-slate-300">
                    <option value="tenant-owner" @selected(old('account_role', 'tenant-owner') === 'tenant-owner')>Pemilik tenant / Admin</option>
                    <option value="tenant-supervisor" @selected(old('account_role') === 'tenant-supervisor')>Supervisor (SPV)</option>
                </select>
                <input name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Password (min. 8 karakter)" class="w-full rounded-lg border-slate-300">
                <input name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ulangi password" class="w-full rounded-lg border-slate-300">
            </div>
            <button class="mt-4 w-full rounded-lg bg-emerald-600 py-2.5 font-semibold text-white">Buat Akun</button>
        </form>

        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Username</th>
                        <th class="px-5 py-3">Email</th>
                        <th class="px-5 py-3">Hak akses</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-5 py-4 font-semibold">{{ $user->name }}</td>
                            <td class="px-5 py-4">{{ $user->username ?: '-' }}</td>
                            <td class="px-5 py-4">{{ $user->email }}</td>
                            <td class="px-5 py-4">{{ $user->role->name ?? 'Pengguna' }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full {{ $user->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }} px-2 py-1 text-xs">
                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada akun pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $users->links() }}</div>
        </div>
    </div>
</x-app-layout>
