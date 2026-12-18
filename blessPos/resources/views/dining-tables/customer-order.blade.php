<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesan di {{ $table->tenant_name }} · Meja {{ $table->table_number }}</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f7fb;color:#142d4e;font-family:Arial,sans-serif}.wrap{max-width:900px;margin:auto;padding:20px}.hero{padding:24px;border-radius:20px;background:linear-gradient(135deg,#33208f,#0d9488);color:#fff}.hero h1{margin:0 0 8px;font-size:25px}.hero p{margin:4px 0;color:#e5e7eb}.notice{margin:16px 0;padding:13px;border-radius:12px;background:#fff7ed;color:#9a3412;font-size:14px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:18px 0}.form-grid input,.form-grid textarea{width:100%;padding:12px;border:1px solid #dbe2ea;border-radius:10px;font:inherit}.products{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}.card{padding:12px;border:1px solid #e1e7ef;border-radius:16px;background:#fff}.card img,.placeholder{width:100%;height:145px;border-radius:11px;object-fit:cover;background:#e6f4f2}.placeholder{display:grid;place-items:center;color:#0d9488;font-size:13px}.card h3{margin:10px 0 5px;font-size:16px}.price{color:#0d9488;font-weight:700}.controls{display:flex;align-items:center;justify-content:space-between;margin-top:12px}.controls button{width:38px;height:38px;border:0;border-radius:10px;background:#e6f4f2;color:#0d766d;font-size:22px;font-weight:bold}.qty{font-weight:bold}.submit{position:sticky;bottom:10px;width:100%;margin-top:20px;padding:15px;border:0;border-radius:12px;background:#33208f;color:#fff;font-size:16px;font-weight:bold;box-shadow:0 6px 20px #33208f30}.total{display:flex;justify-content:space-between;margin-top:18px;padding:15px;border-radius:12px;background:#fff;font-weight:bold}.error{color:#b91c1c;font-size:13px}@media(max-width:520px){.wrap{padding:13px}.form-grid{grid-template-columns:1fr}.hero{padding:19px}.hero h1{font-size:22px}}
    </style>
</head>
<body>
<main class="wrap">
    <header class="hero">
        <h1>{{ $table->tenant_name }}</h1>
        <p>{{ $table->floor }} · Meja {{ $table->table_number }} · Maks. {{ $table->capacity }} orang</p>
        <p>Pilih menu, kirim pesanan ke kasir, lalu lakukan pembayaran di kasir.</p>
    </header>
    @if($errors->any())
        <p class="error">{{ $errors->first() }}</p>
    @endif
    @if($products->isEmpty())
        <p class="notice">Menu belum tersedia saat ini. Silakan hubungi staf.</p>
    @else
        <form id="order-form" method="POST" action="{{ route('customer-order.store', ['token' => $table->qr_token]) }}">
            @csrf
            <div class="form-grid">
                <label>Nama (opsional)<input name="customer_name" maxlength="120" value="{{ old('customer_name') }}" placeholder="Nama pemesan"></label>
                <label>No. telepon (opsional)<input name="phone" maxlength="30" value="{{ old('phone') }}" placeholder="Nomor telepon"></label>
                <label>Jumlah pelanggan<input name="guest_count" type="number" min="1" max="{{ $table->capacity }}" required value="{{ old('guest_count', 1) }}"></label>
                <label>Catatan<textarea name="notes" rows="2" maxlength="1000" placeholder="Contoh: tidak pedas">{{ old('notes') }}</textarea></label>
            </div>
            <h2>Pilih menu</h2>
            <div class="products">
                @foreach($products as $product)
                    <article class="card" data-product-id="{{ $product->id }}" data-price="{{ $product->selling_price }}">
                        @if($product->image_path)
                            <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'placeholder',textContent:'Foto tidak tersedia'}))">
                        @else
                            <div class="placeholder">Foto belum tersedia</div>
                        @endif
                        <h3>{{ $product->name }}</h3>
                        @if($product->description)<p>{{ $product->description }}</p>@endif
                        <div class="price">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</div>
                        <div class="controls">
                            <button type="button" aria-label="Kurangi" data-change="-1">−</button>
                            <span class="qty" data-quantity>0</span>
                            <button type="button" aria-label="Tambah" data-change="1">+</button>
                        </div>
                        <input type="hidden" data-order-product name="items[{{ $loop->index }}][product_id]" value="{{ $product->id }}" disabled>
                        <input type="hidden" data-order-quantity name="items[{{ $loop->index }}][quantity]" value="0" disabled>
                    </article>
                @endforeach
            </div>
            <div class="total"><span>Total pesanan</span><span id="order-total">Rp 0</span></div>
            <button type="submit" class="submit">Kirim Pesanan · Bayar di Kasir</button>
        </form>
    @endif
</main>
<script>
    const formatRupiah = value => `Rp ${new Intl.NumberFormat('id-ID').format(value)}`;
    let orderTotal = 0;
    document.querySelectorAll('.card[data-product-id]').forEach(card => {
        let quantity = 0;
        const quantityLabel = card.querySelector('[data-quantity]');
        const productInput = card.querySelector('[data-order-product]');
        const quantityInput = card.querySelector('[data-order-quantity]');
        card.querySelectorAll('[data-change]').forEach(button => button.addEventListener('click', () => {
            quantity = Math.max(0, quantity + Number(button.dataset.change));
            quantityLabel.textContent = quantity;
            quantityInput.value = quantity;
            productInput.disabled = quantity === 0;
            quantityInput.disabled = quantity === 0;
            orderTotal = 0;
            document.querySelectorAll('.card[data-product-id]').forEach(item => {
                orderTotal += Number(item.dataset.price) * Number(item.querySelector('[data-order-quantity]').value);
            });
            document.getElementById('order-total').textContent = formatRupiah(orderTotal);
        }));
    });
    document.getElementById('order-form')?.addEventListener('submit', event => {
        if (orderTotal <= 0) {
            event.preventDefault();
            alert('Pilih minimal satu menu sebelum mengirim pesanan.');
        }
    });
</script>
</body>
</html>
