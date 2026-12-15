<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Transaksi</p><h1 class="text-2xl font-bold text-slate-900">Riwayat Penjualan</h1></div></x-slot>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm"><thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Invoice</th><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Kasir</th><th class="px-5 py-3">Metode</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3">Aksi</th></tr></thead>
        <tbody class="divide-y">
            @forelse($transactions as $transaction)
                @php($paymentBadge = match($transaction->payment_method) { 'cash' => 'bg-emerald-100 text-emerald-800', 'qris' => 'bg-sky-100 text-sky-800', 'card' => 'bg-violet-100 text-violet-800', default => 'bg-slate-100 text-slate-600' })
                @php($paymentLabel = match($transaction->payment_method) { 'cash' => 'Tunai', 'qris' => 'QRIS', 'card' => 'Kartu', default => ucfirst($transaction->payment_method) })
                <tr class="hover:bg-slate-50/70">
                    <td class="px-5 py-4 font-semibold">{{ $transaction->invoice_number }}</td>
                    <td class="px-5 py-4 text-slate-500">{{ $transaction->created_at->format('d M Y, H:i') }}</td>
                    <td class="px-5 py-4">{{ $transaction->cashier->name ?? '-' }}</td>
                    <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $paymentBadge }}">{{ $paymentLabel }}</span></td>
                    <td class="px-5 py-4 text-right font-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    <td class="px-5 py-4"><a class="font-semibold text-violet-700 hover:underline" href="{{ route('transactions.show', $transaction) }}">Detail / Cetak</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada transaksi.</td></tr>
            @endforelse
        </tbody></table>
        <div class="p-4">{{ $transactions->links() }}</div>
    </div>
</x-app-layout>
