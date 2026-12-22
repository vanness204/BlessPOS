<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesanan terkirim</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#dff6e9;color:#142d4e;font-family:Arial,sans-serif}.card{width:min(92%,480px);padding:30px;border-radius:22px;background:#c2efdd;text-align:center;box-shadow:0 12px 40px #142d4e15}.icon{margin:auto;display:grid;place-items:center;width:70px;height:70px;border-radius:50%;background:#dcfce7;color:#15803d;font-size:38px}.number{margin:18px 0;padding:13px;border-radius:11px;background:#e7f7f0;font-size:18px;font-weight:bold}.amount{font-size:23px;font-weight:bold;color:#0d9488}.hint{margin-top:22px;padding:13px;border-radius:11px;background:#fff7ed;color:#9a3412;font-size:14px}a{display:inline-block;margin-top:18px;color:#0d766d;font-weight:bold}
    </style>
</head>
<body>
    <main class="card">
        <div class="icon">✓</div>
        <h1>Pesanan terkirim</h1>
        <p>{{ $table->floor }} · Meja {{ $table->table_number }}</p>
        <div class="number">{{ $order->order_number }}</div>
        <p>Total pesanan</p>
        <div class="amount">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
        <div class="hint">Pesanan sedang menunggu staf. Silakan lakukan pembayaran di kasir.</div>
        <a href="{{ route('customer-order.show', ['token' => $table->qr_token]) }}">Kembali ke menu</a>
    </main>
</body>
</html>
