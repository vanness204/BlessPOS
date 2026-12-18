<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Point of Sale</p><h1 class="text-2xl font-bold text-slate-900">Kasir</h1></div></x-slot>
    <div class="grid gap-6 lg:grid-cols-[1fr_380px]" x-data="{ cart: [], discount: 0, payment: 'cash', paid: 0, customerPoints: 0, rewardPoints: 0, rewardAmount: 0, redeemPoints: 0, voucherCode: '', claimedVouchers: [], subtotal() { return this.cart.reduce((sum, item) => sum + item.price * item.quantity, 0) }, voucherDiscount() { const voucher = this.claimedVouchers.find((item) => item.code.toUpperCase() === this.voucherCode.trim().toUpperCase()); const base = Math.max(0, this.subtotal() - Number(this.discount || 0)); if (!voucher) return 0; return voucher.discount_type === 'percentage' ? Math.floor(base * voucher.discount_value / 100) : Math.min(base, voucher.discount_value) }, rewardDiscount() { return this.rewardPoints > 0 ? Math.floor(this.redeemPoints / this.rewardPoints) * this.rewardAmount : 0 }, total() { return Math.max(0, this.subtotal() - Number(this.discount || 0) - this.voucherDiscount() - this.rewardDiscount()) } }" x-effect="if (payment === 'qris') paid = total()">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
            @foreach($products as $product)
                <button type="button" class="rounded-2xl border border-slate-200 bg-white p-4 text-left shadow-sm hover:border-emerald-400" @click="const found=cart.find(i=>i.product_id==={{ $product->id }}); if(found){found.quantity++}else{cart.push({product_id:{{ $product->id }}, name:@js($product->name), price:{{ $product->selling_price }}, quantity:1})}">
                    @if($product->image_path)
                        <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}" class="h-16 w-full rounded-xl object-cover">
                    @else
                        <span class="block h-16 rounded-xl bg-slate-100"></span>
                    @endif
                    <strong class="mt-3 block text-sm">{{ $product->name }}</strong>
                    <span class="mt-1 block text-sm font-semibold text-emerald-700">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                    <span class="text-xs text-slate-400">Stok {{ $product->stock }}</span>
                </button>
            @endforeach
        </div>
        <form method="POST" action="{{ route('pos.store') }}" class="h-fit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="font-bold">Keranjang</h2>
            <div class="mt-4 min-h-48 space-y-3">
                <template x-if="cart.length===0"><p class="py-12 text-center text-sm text-slate-400">Belum ada produk dipilih.</p></template>
                <template x-for="(item,index) in cart" :key="item.product_id">
                    <div class="flex items-center gap-3 border-b pb-3">
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold" x-text="item.name"></p><p class="text-xs text-slate-500" x-text="'Rp '+item.price.toLocaleString('id-ID')"></p></div>
                        <button type="button" @click="item.quantity--; if(item.quantity<1) cart.splice(index,1)" class="h-7 w-7 rounded bg-slate-100">-</button>
                        <span class="w-6 text-center text-sm" x-text="item.quantity"></span>
                        <button type="button" @click="item.quantity++" class="h-7 w-7 rounded bg-slate-100">+</button>
                        <input type="hidden" :name="`items[${index}][product_id]`" :value="item.product_id"><input type="hidden" :name="`items[${index}][quantity]`" :value="item.quantity">
                    </div>
                </template>
            </div>
            <label class="mt-4 block text-xs font-semibold text-slate-600">Pelanggan untuk loyalty
                <select name="customer_id" class="mt-1 w-full rounded-lg border-slate-300 text-sm" @change="const option=$event.target.selectedOptions[0]; customerPoints=Number(option.dataset.points||0); rewardPoints=Number(option.dataset.rewardPoints||0); rewardAmount=Number(option.dataset.rewardAmount||0); claimedVouchers=JSON.parse(option.dataset.vouchers||'[]'); redeemPoints=0">
                    <option value="" data-points="0" data-reward-points="0" data-reward-amount="0" data-vouchers="[]">Tanpa pelanggan</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" data-points="{{ $customer->points_balance }}" data-reward-points="{{ $customer->reward_points }}" data-reward-amount="{{ $customer->reward_amount }}" data-vouchers="{{ json_encode($customer->claimed_vouchers) }}">{{ $customer->name }} · {{ $customer->points_balance }} poin</option>
                    @endforeach
                </select>
            </label>
            <input type="number" name="redeem_points" x-model.number="redeemPoints" min="0" :max="customerPoints" :step="rewardPoints || 1" placeholder="Poin yang ditukarkan" class="mt-3 w-full rounded-lg border-slate-300" :disabled="rewardPoints===0">
            <label class="mt-3 block text-xs font-semibold text-slate-600">Kode voucher yang sudah diklaim
                <input name="voucher_code" x-model="voucherCode" maxlength="40" placeholder="Contoh: HEMAT10" class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </label>
            <input type="number" name="discount" x-model.number="discount" min="0" placeholder="Diskon" class="mt-4 w-full rounded-lg border-slate-300">
            <select name="payment_method" x-model="payment" class="mt-3 w-full rounded-lg border-slate-300"><option value="cash">Tunai</option><option value="qris">QRIS</option><option value="card">Kartu</option></select>
            <label class="mt-3 block text-xs font-semibold text-slate-600">Jumlah bayar
                <input type="number" name="paid_amount" x-model.number="paid" min="0" :required="payment !== 'qris'" :readonly="payment === 'qris'" :class="payment === 'qris' ? 'bg-slate-100 text-slate-600' : ''" placeholder="Jumlah bayar" class="mt-1 w-full rounded-lg border-slate-300">
            </label>
            <p x-show="payment === 'qris'" class="mt-1 text-[11px] text-slate-500">Nominal QRIS mengikuti total akhir transaksi secara otomatis.</p>
            <div class="mt-5 flex justify-between border-t pt-4"><span class="font-semibold">Total</span><strong x-text="'Rp '+total().toLocaleString('id-ID')"></strong></div>
            @if($errors->any())<p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>@endif
            <button class="mt-5 w-full rounded-lg bg-emerald-600 px-4 py-3 font-bold text-white" :disabled="cart.length===0">Bayar & Cetak</button>
        </form>
    </div>
</x-app-layout>
