<aside class="fixed inset-y-0 left-0 z-40 hidden w-[220px] flex-col overflow-y-auto overscroll-contain bg-[#33208f] text-white lg:flex" x-data="{ extra:false }">
    <a href="{{ route('dashboard') }}" class="flex h-[68px] shrink-0 items-center gap-3 px-5">
        <x-application-logo class="h-9 w-9 rounded-lg object-contain" />
        <div><p class="text-base font-black leading-none">Bless POS</p><p class="mt-1 text-[9px] font-semibold text-violet-200">ALL IN ONE SOLUTION</p></div>
    </a>

    <div class="shrink-0 border-t border-white/10 px-3 pb-3 pt-3">
        <p class="mb-2 px-3 text-[9px] font-bold uppercase tracking-widest text-violet-300">Menu Utama</p>
        @php
            $mainItems = [
                ['Dashboard', 'dashboard', 'dashboard', 'D'],
                ['Transaksi POS', 'pos.index', 'pos.*', 'T'],
                ['Meja & QR Pelanggan', 'dining-tables.index', 'dining-tables.*', 'M'],
                ['Master', 'master.index', 'master.*', 'M'],
                ['Inventory', 'inventory.index', 'inventory.*', 'I'],
                ['Pembelian', 'purchases.index', 'purchases.*', 'P'],
                ['CRM', 'crm.index', 'crm.*', 'C'],
                ['Karyawan', 'employees.index', 'employees.*', 'K'],
                ['Laporan', 'reports.index', 'reports.*', 'L'],
                ['Pengaturan', 'settings.index', 'settings.*', 'S'],
            ];
            if (auth()->user()->role?->slug === 'tenant-owner') {
                $mainItems[] = ['Pembayaran Paket', 'subscription.index', 'subscription.*', 'B'];
            }
        @endphp
        @foreach($mainItems as [$label, $route, $pattern, $icon])
            <a href="{{ route($route) }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold {{ request()->routeIs($pattern) ? 'bg-white/20 text-white shadow-sm' : 'text-violet-100 hover:bg-white/10' }}">
                <span class="grid h-5 w-5 place-items-center rounded text-[10px] {{ request()->routeIs($pattern) ? 'bg-violet-500' : 'border border-white/30' }}">{{ $icon }}</span>
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="shrink-0 border-t border-white/10 px-3 py-3">
        <p class="mb-2 px-3 text-[9px] font-bold uppercase tracking-widest text-violet-300">Fitur Tambahan</p>
        @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
            <a href="{{ route('tenants.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">F</span>Pengelolaan Tenant</a>
            <a href="{{ route('subscription-plans.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">P</span>Kelola Paket Langganan</a>
            <a href="{{ route('subscription-payments.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">V</span>Verifikasi Pembayaran</a>
        @endif
        <a href="{{ route('reservations.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">R</span>Reservasi</a>
        <a href="{{ route('loyalty.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">L</span>Program Loyalitas</a>
        <a href="{{ route('gift-cards.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">G</span>Gift Card</a>
        <a href="{{ route('vouchers.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">V</span>Voucher</a>
        <button class="mt-1 flex h-9 w-full items-center justify-between rounded-lg px-3 text-xs font-semibold text-violet-100 hover:bg-white/10" @click="extra=!extra"><span>••• Lainnya</span><span x-text="extra?'⌃':'⌄'"></span></button>
        <div x-show="extra" x-cloak class="mt-1 space-y-1 rounded-lg bg-black/10 p-2">
            <a href="{{ route('products.index') }}" class="block rounded-md px-3 py-2 text-xs text-violet-100 hover:bg-white/10">Produk</a>
            <a href="{{ route('suppliers.index') }}" class="block rounded-md px-3 py-2 text-xs text-violet-100 hover:bg-white/10">Supplier</a>
            <a href="{{ route('transactions.index') }}" class="block rounded-md px-3 py-2 text-xs text-violet-100 hover:bg-white/10">Riwayat Transaksi</a>
            @if(auth()->user()->role?->slug !== 'tenant-owner')
                <a href="{{ route('subscription.index') }}" class="block rounded-md px-3 py-2 text-xs text-violet-100 hover:bg-white/10">Paket Langganan</a>
            @endif
            @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
                <a href="{{ route('foodcourts.index') }}" class="block rounded-md px-3 py-2 text-xs text-violet-100 hover:bg-white/10">Foodcourt</a>
            @endif
        </div>
    </div>

    <div class="mt-auto shrink-0 px-3 pb-4">
        <div class="rounded-xl bg-[#4d31b4] p-3">
            <p class="text-xs font-bold">Bless POS <span class="text-amber-300">Langganan</span></p>
            <p class="mt-2 text-xs font-semibold text-violet-200">Pilih paket sesuai kebutuhan</p>
            <a href="{{ route('subscription.index') }}" class="mt-3 block w-full rounded-lg bg-white py-2 text-center text-[10px] font-bold text-[#33208f] hover:bg-violet-50">Lihat Paket →</a>
        </div>
        <div class="mt-3 flex items-center justify-between px-1 text-[9px] text-violet-300">
            <span>v1.0.0 • 2026 Bless POS</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-[9px] font-bold text-white hover:text-red-200" title="Keluar dari akun">Keluar</button>
            </form>
        </div>
    </div>
</aside>

<nav class="sticky top-0 z-40 flex h-14 items-center border-b bg-white px-4 lg:hidden" x-data="{ open:false }">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-black text-violet-800">
        <x-application-logo class="h-8 w-8 rounded-md object-contain" />
        Bless POS
    </a>
    <button @click="open=!open" class="ml-auto rounded-lg border px-3 py-2">☰</button>
    <div x-show="open" class="absolute left-0 right-0 top-14 max-h-[calc(100vh_-_3.5rem)] overflow-y-auto border-b bg-white p-3 shadow-lg">
        <div class="grid grid-cols-2 gap-2 text-sm">
            <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2">Dashboard</a>
            <a href="{{ route('pos.index') }}" class="rounded-lg px-3 py-2">Transaksi POS</a>
            <a href="{{ route('dining-tables.index') }}" class="rounded-lg px-3 py-2">Meja & QR Pelanggan</a>
            <a href="{{ route('master.index') }}" class="rounded-lg px-3 py-2">Master</a>
            <a href="{{ route('inventory.index') }}" class="rounded-lg px-3 py-2">Inventory</a>
            <a href="{{ route('purchases.index') }}" class="rounded-lg px-3 py-2">Pembelian</a>
            <a href="{{ route('crm.index') }}" class="rounded-lg px-3 py-2">CRM</a>
            <a href="{{ route('employees.index') }}" class="rounded-lg px-3 py-2">Karyawan</a>
            <a href="{{ route('reports.index') }}" class="rounded-lg px-3 py-2">Laporan</a>
            <a href="{{ route('settings.index') }}" class="rounded-lg px-3 py-2">Pengaturan</a>
            <a href="{{ route('reservations.index') }}" class="rounded-lg px-3 py-2">Reservasi</a>
            <a href="{{ route('loyalty.index') }}" class="rounded-lg px-3 py-2">Program Loyalitas</a>
            <a href="{{ route('gift-cards.index') }}" class="rounded-lg px-3 py-2">Gift Card</a>
            <a href="{{ route('vouchers.index') }}" class="rounded-lg px-3 py-2">Voucher</a>
            <a href="{{ route('products.index') }}" class="rounded-lg px-3 py-2">Produk</a>
            <a href="{{ route('suppliers.index') }}" class="rounded-lg px-3 py-2">Supplier</a>
            @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
                <a href="{{ route('tenants.index') }}" class="rounded-lg px-3 py-2">Pengelolaan Tenant</a>
                <a href="{{ route('foodcourts.index') }}" class="rounded-lg px-3 py-2">Foodcourt</a>
            @endif
            <a href="{{ route('transactions.index') }}" class="rounded-lg px-3 py-2">Riwayat Transaksi</a>
            @if(auth()->user()->role?->slug === 'tenant-owner')
                <a href="{{ route('subscription.index') }}" class="rounded-lg px-3 py-2">Pembayaran Paket</a>
            @else
                <a href="{{ route('subscription.index') }}" class="rounded-lg px-3 py-2">Paket Langganan</a>
            @endif
            @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
                <a href="{{ route('subscription-plans.index') }}" class="rounded-lg px-3 py-2">Kelola Paket Langganan</a>
                <a href="{{ route('subscription-payments.index') }}" class="rounded-lg px-3 py-2">Verifikasi Pembayaran</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="col-span-2">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-red-50 px-3 py-2 text-left text-sm font-bold text-red-600">Keluar dari Akun</button>
            </form>
        </div>
    </div>
</nav>
