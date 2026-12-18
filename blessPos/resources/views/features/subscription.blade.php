<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Langganan Bless POS</p>
            <h1 class="text-2xl font-black text-slate-900">Pilih Paket</h1>
        </div>
    </x-slot>

    <div class="mx-auto mb-6 max-w-5xl space-y-4">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-black text-slate-900">Status Langganan</h2>
            <p class="mt-2 text-sm text-slate-600">
                @if($tenant->subscription_ends_at && \Illuminate\Support\Carbon::parse($tenant->subscription_ends_at)->isFuture())
                    Paket {{ $activePlan->plan_name ?? 'langganan' }} aktif
                    sampai {{ \Illuminate\Support\Carbon::parse($tenant->subscription_ends_at)->format('d M Y') }}.
                @elseif($tenant->subscription_ends_at)
                    Masa langganan berakhir pada {{ \Illuminate\Support\Carbon::parse($tenant->subscription_ends_at)->format('d M Y') }}.
                @else
                    Belum ada masa langganan aktif yang tercatat.
                @endif
            </p>
        </section>
        @if($paymentRequests->isNotEmpty())
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-black text-slate-900">Riwayat Permintaan Pembayaran</h2>
                <div class="mt-4 divide-y divide-slate-100">
                    @foreach($paymentRequests as $paymentRequest)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div>
                                <p class="font-bold text-slate-800">{{ $paymentRequest->plan_name }} · Rp {{ number_format($paymentRequest->amount, 0, ',', '.') }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $paymentRequest->payment_method === 'cash' ? 'Tunai' : 'Transfer bank' }} · {{ $paymentRequest->created_at }}</p>
                                @if($paymentRequest->review_note)
                                    <p class="mt-1 text-xs text-slate-500">Catatan admin: {{ $paymentRequest->review_note }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $paymentRequest->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($paymentRequest->status === 'rejected' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$paymentRequest->status] ?? $paymentRequest->status }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <div class="mx-auto grid max-w-5xl gap-5 md:grid-cols-2">
        @forelse($plans as $plan)
            <section class="rounded-2xl border border-violet-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-700">{{ $plan->billing_label }}</span>
                        <h2 class="mt-4 text-2xl font-black text-slate-900">{{ $plan->name }}</h2>
                        <p class="mt-2 max-w-xl text-sm leading-6 text-slate-500">{{ $plan->description }}</p>
                    </div>
                    <p class="text-right text-sm font-semibold text-slate-500">
                        <span class="block text-3xl font-black text-slate-900">Rp {{ number_format($plan->price, 0, ',', '.') }}</span>
                        {{ $plan->billing_label }}
                    </p>
                </div>

                <div class="my-7 border-t border-slate-100"></div>
                <h3 class="font-bold text-slate-800">Termasuk dalam paket</h3>
                <ul class="mt-4 grid gap-3">
                    @foreach($plan->features ?? [] as $feature)
                        <li class="flex items-start gap-2 text-sm text-slate-600">
                            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-black text-emerald-700">✓</span>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>

                <a href="{{ route('subscription.checkout', ['plan' => $plan->id]) }}" class="mt-8 inline-flex rounded-lg bg-violet-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-violet-800">Lanjut ke Pembayaran</a>
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-sm text-slate-500 md:col-span-2">
                Belum ada paket aktif. Hubungi admin Bless POS untuk informasi langganan.
            </div>
        @endforelse
    </div>
</x-app-layout>
