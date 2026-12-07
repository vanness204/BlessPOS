<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Langganan Bless POS</p>
            <h1 class="text-2xl font-black text-slate-900">Pembayaran Paket</h1>
        </div>
    </x-slot>

    <div class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-[1fr_320px]">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-700">Checkout</span>
            <h2 class="mt-4 text-xl font-black text-slate-900">Ringkasan pesanan</h2>
            <div class="mt-6 flex items-start justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <p class="font-bold text-slate-800">{{ $plan['name'] }}</p>
                    <p class="mt-1 text-sm text-slate-500">Langganan {{ $plan['billing'] }}</p>
                </div>
                <p class="shrink-0 text-right text-lg font-black text-slate-900">Rp {{ number_format($plan['price'], 0, ',', '.') }}</p>
            </div>
            <div class="mt-5 flex justify-between gap-4 text-sm">
                <span class="font-bold text-slate-700">Total pembayaran</span>
                <span class="font-black text-violet-700">Rp {{ number_format($plan['price'], 0, ',', '.') }}</span>
            </div>

            @if(session('demoPaymentResult') === 'success')
                <div role="status" class="mt-7 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <h3 class="text-sm font-bold text-emerald-900">Simulasi pembayaran berhasil</h3>
                    <p class="mt-1 text-sm leading-6 text-emerald-800">Hasil ini hanya untuk pengujian. Tidak ada pembayaran riil dan langganan tidak diaktifkan.</p>
                </div>
            @elseif(session('demoPaymentResult') === 'failed')
                <div role="status" class="mt-7 rounded-xl border border-red-200 bg-red-50 p-4">
                    <h3 class="text-sm font-bold text-red-900">Simulasi pembayaran gagal</h3>
                    <p class="mt-1 text-sm leading-6 text-red-800">Hasil ini hanya untuk pengujian. Tidak ada pembayaran riil dan langganan tidak diaktifkan.</p>
                </div>
            @elseif($demoPaymentsEnabled)
                <div class="mt-7 rounded-xl border border-sky-200 bg-sky-50 p-4">
                    <h3 class="text-sm font-bold text-sky-900">Mode simulasi pembayaran aktif</h3>
                    <p class="mt-1 text-sm leading-6 text-sky-800">Gunakan tombol di bawah untuk mencoba skenario berhasil atau gagal. Ini tidak menagih uang dan tidak mengaktifkan paket.</p>
                </div>

                <form method="POST" action="{{ route('subscription.checkout.simulate') }}" class="mt-4 flex flex-wrap gap-3">
                    @csrf
                    <button type="submit" name="outcome" value="success" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">Simulasikan Berhasil</button>
                    <button type="submit" name="outcome" value="failed" class="rounded-lg bg-red-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-red-700">Simulasikan Gagal</button>
                </form>
            @else
                <div class="mt-7 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <h3 class="text-sm font-bold text-amber-900">Metode pembayaran belum tersedia</h3>
                    <p class="mt-1 text-sm leading-6 text-amber-800">Pembayaran belum dikonfigurasi, jadi belum ada transaksi atau tagihan yang diproses. Aktifkan mode simulasi untuk pengujian lokal atau hubungkan payment gateway sebelum menerima pembayaran.</p>
                </div>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('subscription.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Kembali ke Paket</a>
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-violet-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-violet-800">Kembali ke Dashboard</a>
            </div>
        </section>

        <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-black text-slate-900">Langkah berikutnya</h2>
            <p class="mt-3 text-sm leading-6 text-slate-500">Admin Bless POS akan memberikan instruksi pembayaran setelah metode pembayaran resmi dikonfigurasi.</p>
            <p class="mt-4 rounded-lg bg-slate-50 p-3 text-xs leading-5 text-slate-500">Jangan melakukan transfer sebelum menerima instruksi pembayaran resmi.</p>
        </aside>
    </div>
</x-app-layout>
