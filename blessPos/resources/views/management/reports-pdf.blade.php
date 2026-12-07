<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        p { margin: 4px 0; }
        table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        th, td { padding: 6px; border: 1px solid #cbd5e1; text-align: left; }
        th { background: #f1f5f9; }
        .number { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <h1>Laporan Penjualan Bless POS</h1>
    <p>Dibuat: {{ now()->format('d-m-Y H:i') }}</p>
    @if(!empty($filters['date_from']) || !empty($filters['date_to']))
        <p>Periode: {{ $filters['date_from'] ?? 'awal' }} s/d {{ $filters['date_to'] ?? 'sekarang' }}</p>
    @endif
    <p>Jumlah transaksi: {{ $transactions->count() }} | Total penjualan: Rp {{ number_format($sales, 0, ',', '.') }}</p>

    <table>
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Invoice</th>
                <th>Tanggal</th>
                <th>Kasir</th>
                <th>Metode</th>
                <th>Status</th>
                <th class="number">Subtotal</th>
                <th class="number">Diskon</th>
                <th class="number">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $transaction)
                <tr>
                    <td>{{ $transaction->tenant?->name ?? '-' }}</td>
                    <td>{{ $transaction->invoice_number }}</td>
                    <td>{{ $transaction->created_at?->format('d-m-Y H:i') ?? '-' }}</td>
                    <td>{{ $transaction->cashier?->name ?? '-' }}</td>
                    <td>{{ strtoupper($transaction->payment_method) }}</td>
                    <td>{{ $transaction->status }}</td>
                    <td class="number">{{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($transaction->discount, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($transaction->total, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="9">Tidak ada transaksi untuk filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
