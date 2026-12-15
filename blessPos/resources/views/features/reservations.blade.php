<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Fitur Tambahan Bless POS</p><h1 class="text-2xl font-black text-slate-900">Reservasi</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div class="grid gap-6 lg:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('reservations.store') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="mb-4 font-bold">Tambah Reservasi</h2>
            <div class="space-y-3">
                <input name="customer_name" value="{{ old('customer_name') }}" required maxlength="180" placeholder="Nama pelanggan" class="w-full rounded-lg border-slate-300">
                <input name="customer_phone" value="{{ old('customer_phone') }}" maxlength="30" placeholder="Nomor telepon" class="w-full rounded-lg border-slate-300">
                <label class="block text-xs font-semibold text-slate-600">Tanggal dan waktu
                    <input name="reservation_at" type="datetime-local" value="{{ old('reservation_at', now()->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <input name="guest_count" type="number" min="1" max="500" value="{{ old('guest_count', 1) }}" required placeholder="Jumlah tamu" class="w-full rounded-lg border-slate-300">
                <textarea name="notes" maxlength="2000" placeholder="Catatan reservasi" class="w-full rounded-lg border-slate-300">{{ old('notes') }}</textarea>
            </div>
            <button class="mt-4 w-full rounded-lg bg-violet-700 px-4 py-2.5 font-semibold text-white">Simpan Reservasi</button>
        </form>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Jadwal</th><th class="px-5 py-3">Tamu</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Catatan</th><th class="px-5 py-3">Aksi</th></tr></thead>
                    <tbody class="divide-y">
                        @forelse($reservations as $reservation)
                            <tr>
                                <td class="px-5 py-4 font-semibold">{{ $reservation->customer_name }}<br><span class="font-normal text-slate-500">{{ $reservation->customer_phone ?: '-' }}</span></td>
                                <td class="px-5 py-4">{{ \Illuminate\Support\Carbon::parse($reservation->reservation_at)->format('d M Y H:i') }}</td>
                                <td class="px-5 py-4">{{ $reservation->guest_count }}</td>
                                <td class="px-5 py-4"><span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">{{ ucfirst($reservation->status) }}</span></td>
                                <td class="px-5 py-4">{{ $reservation->notes ?: '-' }}</td>
                                <td class="px-5 py-4">
                                    @php
                                        $nextStatus = [
                                            'pending' => ['confirmed' => 'Konfirmasi'],
                                            'confirmed' => ['arrived' => 'Tandai Datang'],
                                            'arrived' => ['seated' => 'Tandai Menempati'],
                                            'seated' => ['completed' => 'Selesaikan'],
                                        ][$reservation->status] ?? [];
                                    @endphp
                                    <div class="flex gap-2">
                                        @foreach($nextStatus as $status => $label)
                                            <form method="POST" action="{{ route('reservations.status', $reservation->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $status }}">
                                                <button class="whitespace-nowrap rounded-lg bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-700">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                        @if(in_array($reservation->status, ['pending', 'confirmed', 'arrived'], true))
                                            <form method="POST" action="{{ route('reservations.status', $reservation->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="cancelled">
                                                <button class="whitespace-nowrap rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">Batalkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada reservasi. Gunakan formulir untuk menambahkan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $reservations->links() }}</div>
        </div>
    </div>
</x-app-layout>
