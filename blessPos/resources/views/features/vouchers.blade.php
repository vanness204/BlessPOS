<x-app-layout>
    <x-slot name="header"><div><p class="text-sm text-slate-500">Promosi dan retensi pelanggan</p><h1 class="text-2xl font-black text-slate-900">Voucher</h1></div></x-slot>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    @if(session('success'))<div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif
    <div class="grid gap-6 xl:grid-cols-[360px_1fr]">
        <form method="POST" action="{{ route('vouchers.store') }}" class="h-fit rounded-2xl border bg-white p-5">
            @csrf
            <h2 class="mb-4 font-bold">Buat Voucher</h2>
            <div class="space-y-3">
                <input name="name" value="{{ old('name') }}" required maxlength="150" placeholder="Nama promosi" class="w-full rounded-lg border-slate-300">
                <input name="code" value="{{ old('code') }}" required maxlength="40" placeholder="Kode voucher" class="w-full rounded-lg border-slate-300">
                <select name="discount_type" required class="w-full rounded-lg border-slate-300">
                    <option value="fixed" @selected(old('discount_type', 'fixed') === 'fixed')>Potongan nominal (Rp)</option>
                    <option value="percentage" @selected(old('discount_type') === 'percentage')>Potongan persentase (%)</option>
                </select>
                <input name="discount_value" type="number" min="1" step="0.01" value="{{ old('discount_value') }}" required placeholder="Nilai diskon" class="w-full rounded-lg border-slate-300">
                <label class="block text-xs font-semibold text-slate-600">Mulai berlaku
                    <input name="starts_at" type="date" value="{{ old('starts_at') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="block text-xs font-semibold text-slate-600">Berlaku sampai
                    <input name="expires_at" type="date" value="{{ old('expires_at') }}" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <input name="usage_limit" type="number" min="1" value="{{ old('usage_limit') }}" placeholder="Batas penggunaan (opsional)" class="w-full rounded-lg border-slate-300">
            </div>
            <button class="mt-4 w-full rounded-lg bg-violet-700 py-2.5 font-semibold text-white">Simpan Voucher</button>
        </form>

        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Kode / Nama</th><th class="px-5 py-3">Diskon</th><th class="px-5 py-3">Berlaku</th><th class="px-5 py-3">Klaim pelanggan</th></tr></thead>
                <tbody class="divide-y">
                    @forelse($vouchers as $voucher)
                        <tr>
                            <td class="px-5 py-4"><strong class="font-mono">{{ $voucher->code }}</strong><br>{{ $voucher->name }}</td>
                            <td class="px-5 py-4">{{ $voucher->discount_type === 'percentage' ? $voucher->discount_value.'%' : 'Rp '.number_format($voucher->discount_value, 0, ',', '.') }}</td>
                            <td class="px-5 py-4">{{ $voucher->starts_at ?: 'Sekarang' }} – {{ $voucher->expires_at ?: 'Tanpa batas' }}</td>
                            <td class="px-5 py-4">
                                @php($claimedCustomerIdsForVoucher = $claimedCustomerIds->get($voucher->id, []))
                                @php($hasUnclaimedCustomers = $customers->contains(fn ($customer) => ! in_array((int) $customer->id, $claimedCustomerIdsForVoucher, true)))
                                @if($customers->isNotEmpty())
                                    <form method="POST" action="{{ route('vouchers.claim', $voucher->id) }}" class="flex gap-2">
                                        @csrf
                                        <select name="customer_id" required class="max-w-44 rounded-lg border-slate-300 text-xs">
                                            <option value="">Pilih pelanggan</option>
                                            @foreach($customers as $customer)
                                                @php($customerAlreadyClaimed = in_array((int) $customer->id, $claimedCustomerIdsForVoucher, true))
                                                <option value="{{ $customer->id }}" @disabled($customerAlreadyClaimed)>{{ $customer->name }}{{ $customerAlreadyClaimed ? ' (Sudah diklaim)' : '' }}</option>
                                            @endforeach
                                        </select>
                                        <button @disabled(! $hasUnclaimedCustomers) class="whitespace-nowrap rounded-lg bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-700 disabled:cursor-not-allowed disabled:opacity-50">Klaim</button>
                                    </form>
                                    @unless($hasUnclaimedCustomers)<span class="mt-1 block text-xs text-slate-400">Semua pelanggan sudah mengklaim voucher ini.</span>@endunless
                                @else
                                    <span class="text-xs text-slate-400">Tambahkan pelanggan di CRM</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-400">Belum ada voucher.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $vouchers->links() }}</div>
        </div>
    </div>

    <section class="mt-6 overflow-x-auto rounded-2xl border bg-white">
        <div class="border-b px-5 py-4"><h2 class="font-bold">Klaim Voucher</h2></div>
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Kode</th><th class="px-5 py-3">Pelanggan</th><th class="px-5 py-3">Diklaim</th><th class="px-5 py-3">Status</th></tr></thead>
            <tbody class="divide-y">
                @forelse($claims as $claim)
                    <tr><td class="px-5 py-4 font-mono">{{ $claim->code }}</td><td class="px-5 py-4">{{ $claim->customer_name }}</td><td class="px-5 py-4">{{ $claim->claimed_at }}</td><td class="px-5 py-4">{{ $claim->used_at ? 'Sudah digunakan' : 'Belum digunakan' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">Belum ada klaim voucher.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $claims->links() }}</div>
    </section>
</x-app-layout>
