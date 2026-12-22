<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-slate-500">Konfigurasi akun dan bisnis</p>
                <h1 class="text-2xl font-black text-slate-900">Pengaturan</h1>
            </div>
            <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">← Kembali ke Dashboard</a>
        </div>
    </x-slot>

    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            @csrf
            @method('PATCH')

            <div class="border-b border-slate-200 px-6 py-5">
                <h2 class="font-black text-slate-900">Profil Pengguna</h2>
                <p class="mt-1 text-xs text-slate-500">Perbarui foto, identitas, dan informasi kontak akun Anda.</p>
            </div>

            <div class="p-6">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    @if(auth()->user()->avatar_path)
                        <img src="{{ asset('storage/'.auth()->user()->avatar_path) }}" alt="Foto profil" class="h-24 w-24 rounded-2xl object-cover ring-4 ring-violet-50">
                    @else
                        <div class="grid h-24 w-24 place-items-center rounded-2xl bg-violet-600 text-3xl font-black text-white ring-4 ring-violet-50">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <label for="avatar" class="inline-flex cursor-pointer rounded-lg border border-violet-200 bg-violet-50 px-4 py-2.5 text-xs font-bold text-violet-700 hover:bg-violet-100">
                            Pilih Foto Profil
                        </label>
                        <input id="avatar" name="avatar" type="file" accept="image/*" class="hidden">
                        @if(auth()->user()->avatar_path)
                            <label class="ml-2 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-red-600">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-red-300 text-red-600">
                                Hapus foto
                            </label>
                        @endif
                        <p class="mt-2 text-[11px] text-slate-400">Format JPG, PNG, GIF, atau WEBP. Animasi GIF tetap bergerak. Maksimal 2 MB.</p>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="username" class="text-xs font-bold text-slate-700">Username</label>
                        <input id="username" type="text" value="{{ auth()->user()->username }}" placeholder="Belum diatur" readonly autocomplete="username" class="mt-2 w-full rounded-lg border-slate-300 bg-slate-100 text-sm text-slate-600">
                        <p class="mt-1 text-[11px] text-slate-500">Username login dikelola oleh admin.</p>
                    </div>
                    <div>
                        <label for="name" class="text-xs font-bold text-slate-700">Nama Lengkap</label>
                        <input id="name" name="name" value="{{ old('name', auth()->user()->name) }}" required class="mt-2 w-full rounded-lg border-slate-300 bg-slate-50 text-sm focus:border-violet-500 focus:ring-violet-500">
                        @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="email" class="text-xs font-bold text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required class="mt-2 w-full rounded-lg border-slate-300 bg-slate-50 text-sm focus:border-violet-500 focus:ring-violet-500">
                        @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="phone" class="text-xs font-bold text-slate-700">Nomor Telepon</label>
                        <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="Contoh: 081234567890" class="mt-2 w-full rounded-lg border-slate-300 bg-slate-50 text-sm focus:border-violet-500 focus:ring-violet-500">
                        @error('phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-slate-200 px-6 py-4">
                @if(session('status') === 'profile-updated')
                    <p class="text-xs font-semibold text-emerald-600">Profil berhasil diperbarui.</p>
                @else
                    <p class="text-xs text-slate-400">Perubahan akan disimpan ke akun Anda.</p>
                @endif
                <button type="submit" class="rounded-lg bg-violet-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-violet-800">Simpan Perubahan</button>
            </div>
        </form>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="font-black text-slate-900">Informasi Bisnis</h2>
                <dl class="mt-5 space-y-4 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Foodcourt</dt><dd class="text-right font-bold text-slate-800">{{ $foodcourt->name ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Tenant</dt><dd class="text-right font-bold text-slate-800">{{ $tenant->name ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-3"><dt class="text-slate-500">Role</dt><dd class="text-right font-bold text-slate-800">{{ auth()->user()->role->name ?? '-' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Sinkronisasi</dt><dd class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-700">Terhubung</dd></div>
                </dl>
            </div>

            <div class="rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
                <h2 class="font-black text-slate-900">Keamanan Akun</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">Keluar dari sesi saat ini atau buka halaman profil untuk mengubah kata sandi.</p>
                <div class="mt-4 space-y-2">
                    <a href="{{ route('profile.edit') }}" class="block w-full rounded-lg border border-slate-200 px-4 py-2.5 text-center text-xs font-bold text-slate-700 hover:bg-slate-50">Kelola Kata Sandi</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg bg-red-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-red-700">Keluar dari Akun</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
