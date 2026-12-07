<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Fitur Tambahan Bless POS</p><h1 class="text-2xl font-black text-slate-900">Program Loyalitas</h1></div></x-slot>
    @if(session('success'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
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
                    <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Program</th><th class="px-5 py-3">Perolehan Poin</th><th class="px-5 py-3">Penukaran Reward</th><th class="px-5 py-3">Status</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($programs as $program)
                            <tr>
                                <td class="px-5 py-4 font-semibold">{{ $program->name }}</td>
                                <td class="px-5 py-4">{{ $program->points_earned }} poin / Rp {{ number_format($program->spend_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">{{ number_format($program->reward_points, 0, ',', '.') }} poin → Rp {{ number_format($program->reward_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">{{ $program->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada program loyalitas. Tambahkan program pertama Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $programs->links() }}</div>
        </div>
    </div>
</x-app-layout>
