<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Fitur Tambahan Bless POS</p><h1 class="text-2xl font-black text-slate-900">Gift Card</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('gift-cards.store') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="mb-4 font-bold">Terbitkan Gift Card</h2>
            <div class="space-y-3">
                <input name="recipient_name" value="{{ old('recipient_name') }}" maxlength="180" placeholder="Nama penerima (opsional)" class="w-full rounded-lg border-slate-300">
                <label class="block text-xs font-semibold text-slate-600">Saldo awal (Rp)
                    <input name="initial_balance" type="number" min="1" value="{{ old('initial_balance') }}" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block text-xs font-semibold text-slate-600">Tanggal kedaluwarsa (opsional)
                    <input name="expires_at" type="date" min="{{ now()->toDateString() }}" value="{{ old('expires_at') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
            </div>
            <button class="mt-4 w-full rounded-lg bg-violet-700 px-4 py-2.5 font-semibold text-white">Terbitkan Gift Card</button>
            <p class="mt-3 text-xs leading-5 text-slate-500">Kode unik dibuat otomatis. Penukaran saldo dicatat agar riwayatnya dapat diaudit.</p>
        </form>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Penerima</th><th class="px-5 py-3 text-right">Saldo Awal</th><th class="px-5 py-3 text-right">Saldo</th><th class="px-5 py-3">Kedaluwarsa</th><th class="px-5 py-3">Status / Penukaran</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($giftCards as $giftCard)
                            <tr>
                                <td class="px-5 py-4 font-mono font-bold">{{ $giftCard->code }}</td>
                                <td class="px-5 py-4">{{ $giftCard->recipient_name ?: '-' }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($giftCard->initial_balance, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right">Rp {{ number_format($giftCard->balance, 0, ',', '.') }}</td>
                                <td class="px-5 py-4">{{ $giftCard->expires_at ?: 'Tidak ada' }}</td>
                                <td class="px-5 py-4">
                                    <span>{{ ucfirst($giftCard->status) }}</span>
                                    @if($giftCard->status === 'active' && $giftCard->balance > 0 && (!$giftCard->expires_at || $giftCard->expires_at >= today()->toDateString()))
                                        <form method="POST" action="{{ route('gift-cards.redeem', $giftCard->id) }}" class="mt-2 flex gap-2">
                                            @csrf
                                            <input name="amount" type="number" min="1" max="{{ $giftCard->balance }}" required placeholder="Nominal" class="w-28 rounded-lg border-slate-300 text-xs">
                                            <button class="rounded-lg bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-700">Tukarkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada gift card. Terbitkan gift card pertama Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $giftCards->links() }}</div>
        </div>
    </div>
</x-app-layout>
