<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Administrasi Bless POS</p>
            <h1 class="text-2xl font-black text-slate-900">Verifikasi Pembayaran Paket</h1>
        </div>
    </x-slot>

    <section class="space-y-4">
        @forelse($payments as $payment)
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-black text-slate-900">{{ $payment->tenant_name }}</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $payment->plan_name }} · {{ $payment->billing_period === 'monthly' ? 'Bulanan' : 'Tahunan' }}</p>
                        <p class="mt-1 text-sm font-bold text-violet-700">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $payment->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($payment->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                        {{ ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$payment->status] ?? $payment->status }}
                    </span>
                </div>
                <dl class="mt-4 grid gap-2 text-sm text-slate-600 sm:grid-cols-2">
                    <div><dt class="inline font-bold">Metode: </dt><dd class="inline">{{ $payment->payment_method === 'cash' ? 'Tunai' : 'Transfer bank' }}</dd></div>
                    <div><dt class="inline font-bold">Referensi: </dt><dd class="inline">{{ $payment->reference_number ?: '—' }}</dd></div>
                    <div><dt class="inline font-bold">Diajukan: </dt><dd class="inline">{{ $payment->created_at }}</dd></div>
                    @if($payment->review_note)
                        <div><dt class="inline font-bold">Catatan: </dt><dd class="inline">{{ $payment->review_note }}</dd></div>
                    @endif
                </dl>

                @if($payment->status === 'pending')
                    <div class="mt-5 grid gap-4 border-t border-slate-100 pt-4 md:grid-cols-2">
                        <form method="POST" action="{{ route('subscription-payments.review', $payment->id) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="approve">
                            <label class="block text-xs font-semibold text-slate-600">
                                Catatan verifikasi (opsional)
                                <input name="review_note" maxlength="2000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            </label>
                            <button class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800">Setujui dan Aktifkan Paket</button>
                        </form>
                        <form method="POST" action="{{ route('subscription-payments.review', $payment->id) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="decision" value="reject">
                            <label class="block text-xs font-semibold text-slate-600">
                                Alasan penolakan
                                <input name="review_note" required maxlength="2000" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
                            </label>
                            <button class="rounded-lg bg-red-700 px-4 py-2 text-xs font-bold text-white hover:bg-red-800">Tolak Permintaan</button>
                        </form>
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">Belum ada permintaan pembayaran paket.</div>
        @endforelse
    </section>

    <div class="mt-5">{{ $payments->links() }}</div>
</x-app-layout>
