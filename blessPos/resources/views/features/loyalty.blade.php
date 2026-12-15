<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Fitur Tambahan Bless POS</p><h1 class="text-2xl font-black text-slate-900">Program Loyalitas</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('loyalty.store') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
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
</x-app-layout>
