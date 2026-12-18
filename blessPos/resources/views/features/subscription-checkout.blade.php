<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Langganan Bless POS</p>
            <h1 class="text-2xl font-black text-slate-900">Pembayaran Paket</h1>
        </div>
    </x-slot>

    @if($errors->any())
        <div class="mx-auto mb-5 max-w-4xl rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-[1fr_320px]">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-700">Checkout</span>
            <h2 class="mt-4 text-xl font-black text-slate-900">Ringkasan pesanan</h2>
            <div class="mt-6 flex items-start justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <p class="font-bold text-slate-800">{{ $plan->name }}</p>
                    <p class="mt-1 text-sm text-slate-500">Langganan {{ $plan->billing_label }}</p>
                </div>
                <p class="shrink-0 text-right text-lg font-black text-slate-900">Rp {{ number_format($plan->price, 0, ',', '.') }}</p>
            </div>

            <form method="POST" action="{{ route('subscription.payment-requests.store') }}" class="mt-6 space-y-5">
                @csrf
                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                <fieldset>
                    <legend class="text-sm font-bold text-slate-800">Pilih metode pembayaran</legend>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @if($bankTransferAvailable)
                            <label class="cursor-pointer rounded-xl border border-slate-200 p-4 hover:border-violet-400">
                                <span class="flex items-center gap-2 font-bold text-slate-800">
                                    <input type="radio" name="payment_method" value="bank_transfer" @checked(old('payment_method', 'bank_transfer') === 'bank_transfer') class="text-violet-700">
                                    Transfer bank
                                </span>
                                <span class="mt-2 block text-xs leading-5 text-slate-500">{{ $bank['bank_name'] }} · {{ $bank['account_name'] }} · {{ $bank['account_number'] }}</span>
                            </label>
                        @endif
                        <label class="cursor-pointer rounded-xl border border-slate-200 p-4 hover:border-violet-400">
                            <span class="flex items-center gap-2 font-bold text-slate-800">
                                <input type="radio" name="payment_method" value="cash" @checked(old('payment_method', $bankTransferAvailable ? 'bank_transfer' : 'cash') === 'cash') class="text-violet-700">
                                Tunai
                            </span>
                            <span class="mt-2 block text-xs leading-5 text-slate-500">Serahkan pembayaran tunai kepada admin Bless POS untuk diverifikasi.</span>
                        </label>
                    </div>
                    @unless($bankTransferAvailable)
                        <p class="mt-2 text-xs text-amber-700">Transfer bank belum tersedia karena informasi rekening belum dikonfigurasi.</p>
                    @endunless
                </fieldset>

                @if($bankTransferAvailable)
                    <label class="block text-sm font-semibold text-slate-700">
                        Nomor referensi transfer
                        <input name="reference_number" value="{{ old('reference_number') }}" maxlength="100" class="mt-1 w-full rounded-lg border-slate-300 text-sm" placeholder="Wajib diisi untuk transfer bank">
                    </label>
                @endif

                <div class="flex justify-between gap-4 border-t border-slate-100 pt-4 text-sm">
                    <span class="font-bold text-slate-700">Total pembayaran</span>
                    <span class="font-black text-violet-700">Rp {{ number_format($plan->price, 0, ',', '.') }}</span>
                </div>
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                    Pengajuan tidak langsung mengaktifkan paket. Admin akan memeriksa transfer atau menerima pembayaran tunai, lalu memperbarui status langganan.
                </p>
                <div class="flex flex-wrap gap-3">
                    <button class="rounded-lg bg-violet-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-violet-800">Kirim Permintaan Pembayaran</button>
                    <a href="{{ route('subscription.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Kembali ke Paket</a>
                </div>
            </form>
        </section>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-black text-slate-900">Setelah mengajukan</h2>
            <ol class="mt-3 list-inside list-decimal space-y-2 text-sm leading-6 text-slate-500">
                <li>Bayar melalui metode yang dipilih.</li>
                <li>Admin Bless POS memeriksa pembayaran.</li>
                <li>Paket aktif setelah pembayaran disetujui.</li>
            </ol>
        </aside>
    </div>
</x-app-layout>
