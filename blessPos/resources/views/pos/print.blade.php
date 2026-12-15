@php($format = request('format') === 'kitchen' ? 'kitchen' : 'receipt')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $format === 'kitchen' ? 'Tiket Dapur' : 'Struk' }} {{ $transaction->invoice_number }}</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px auto; max-width: 420px; padding: 0 16px; color: #111827; }
        h1, p { margin: 0 0 8px; }
        .muted { color: #6b7280; font-size: 13px; }
        table { border-collapse: collapse; margin: 20px 0; width: 100%; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 8px 0; text-align: left; }
        .right { text-align: right; }
        .actions { display: flex; gap: 8px; margin-bottom: 20px; }
        button, a { background: #f3f4f6; border: 0; border-radius: 6px; color: #111827; cursor: pointer; padding: 9px 12px; text-decoration: none; }
        @media print { .actions { display: none; } body { margin: 0; max-width: none; } }
    </style>
</head>
<body>
    <nav class="actions">
        <a href="{{ route('transactions.index') }}">Kembali</a>
        @if($format === 'receipt')
            <a href="{{ route('transactions.show', ['transaction' => $transaction->id, 'format' => 'kitchen']) }}">Tiket Dapur</a>
        @else
            <a href="{{ route('transactions.show', $transaction) }}">Struk</a>
        @endif
        <button type="button" onclick="window.print()">Cetak</button>
    </nav>
    <h1>{{ $format === 'kitchen' ? 'TIKET DAPUR' : 'BLESS POS' }}</h1>
    <p>{{ $transaction->invoice_number }}</p>
    <p class="muted">{{ $transaction->created_at->format('d M Y, H:i') }} · Kasir: {{ $transaction->cashier->name ?? '-' }}</p>
    @if($customer)<p class="muted">Pelanggan: {{ $customer }}</p>@endif
    <table>
        <thead><tr><th>Item</th><th class="right">Qty</th>@if($format === 'receipt')<th class="right">Jumlah</th>@endif</tr></thead>
        <tbody>
            @foreach($transaction->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    @if($format === 'receipt')<td class="right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>
    @if($format === 'receipt')
        <p>Subtotal <span class="right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span></p>
        @if($transaction->discount > 0)<p>Diskon <span class="right">Rp {{ number_format($transaction->discount, 0, ',', '.') }}</span></p>@endif
        @if($transaction->tax > 0)<p>Pajak <span class="right">Rp {{ number_format($transaction->tax, 0, ',', '.') }}</span></p>@endif
        @if($transaction->service_fee > 0)<p>Biaya layanan <span class="right">Rp {{ number_format($transaction->service_fee, 0, ',', '.') }}</span></p>@endif
        <p><strong>Total: Rp {{ number_format($transaction->total, 0, ',', '.') }}</strong></p>
        <p class="muted">Pembayaran: {{ strtoupper($transaction->payment_method) }} · Dibayar Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</p>
    @endif
</body>
</html>
