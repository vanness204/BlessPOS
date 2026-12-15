<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Analisis bisnis</p>
            <h1 class="text-2xl font-bold text-slate-900">Laporan Penjualan</h1>
        </div>
    </x-slot>

    <div class="mb-6 rounded-2xl border bg-white p-5">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
            @if($tenantOptions->count() > 1)
                <label class="grid gap-1 text-sm font-medium text-slate-600">
                    Tenant
                    <select name="tenant_id" class="rounded-lg border-slate-300">
                        <option value="">Semua tenant yang dapat diakses</option>
                        @foreach($tenantOptions as $tenantOption)
                            <option value="{{ $tenantOption->id }}" @selected(($filters['tenant_id'] ?? '') == $tenantOption->id)>
                                {{ $tenantOption->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="grid gap-1 text-sm font-medium text-slate-600">
                Dari tanggal
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="rounded-lg border-slate-300">
            </label>
            <label class="grid gap-1 text-sm font-medium text-slate-600">
                Sampai tanggal
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="rounded-lg border-slate-300">
            </label>
            <button class="rounded-lg bg-violet-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-violet-800">
                Tampilkan
            </button>
            <a href="{{ route('reports.index') }}" class="rounded-lg border px-4 py-2.5 text-sm font-semibold text-slate-600">
                Reset
            </a>
        </form>
        @if($errors->any())
            <p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>
        @endif
        <div class="mt-4">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Ekspor laporan sesuai filter</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reports.export.excel', $filters) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-800">
                    <span aria-hidden="true">↓</span> Excel
                </a>
                <a href="{{ route('reports.export.pdf', $filters) }}" class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-red-800">
                    <span aria-hidden="true">↓</span> PDF
                </a>
            </div>
        </div>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-sm text-slate-500">Total penjualan</p>
            <p class="mt-2 text-2xl font-bold">Rp {{ number_format($sales, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-sm text-slate-500">Nilai modal katalog</p>
            <p class="mt-2 text-2xl font-bold">Rp {{ number_format($cost, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border bg-white p-5">
            <p class="text-sm text-slate-500">Jumlah transaksi</p>
            <p class="mt-2 text-2xl font-bold">{{ $transactionsCount }}</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-5 py-3">Tenant</th>
                    <th class="px-5 py-3">Invoice</th>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Metode</th>
                    <th class="px-5 py-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($transactions as $transaction)
                    <tr>
                        <td class="px-5 py-4">{{ $transaction->tenant?->name ?? '-' }}</td>
                        <td class="px-5 py-4 font-semibold">{{ $transaction->invoice_number }}</td>
                        <td class="px-5 py-4">{{ $transaction->created_at->format('d M Y H:i') }}</td>
                        @php($paymentBadge = match($transaction->payment_method) { 'cash' => 'bg-emerald-100 text-emerald-800', 'qris' => 'bg-sky-100 text-sky-800', 'card' => 'bg-violet-100 text-violet-800', default => 'bg-slate-100 text-slate-600' })
                        @php($paymentLabel = match($transaction->payment_method) { 'cash' => 'Tunai', 'qris' => 'QRIS', 'card' => 'Kartu', default => ucfirst($transaction->payment_method) })
                        <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $paymentBadge }}">{{ $paymentLabel }}</span></td>
                        <td class="px-5 py-4 text-right font-bold">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data laporan.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $transactions->links() }}</div>
    </div>
</x-app-layout>
