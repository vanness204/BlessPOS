<aside class="fixed inset-y-0 left-0 z-40 hidden w-[220px] flex-col overflow-y-auto overscroll-contain bg-[#142d4e] text-white lg:flex" x-data="{ extra:false }">
    @php($isTenantSupervisor = auth()->user()->role?->slug === 'tenant-supervisor')
    <a href="{{ $isTenantSupervisor ? route('employees.index') : route('dashboard') }}" class="flex h-[68px] shrink-0 items-center gap-3 px-5">
        <x-application-logo class="h-9 w-9 rounded-lg object-contain" />
        <div><p class="text-base font-black leading-none">Bless POS</p><p class="mt-1 text-[9px] font-semibold text-[#b4ebd2]">ALL IN ONE SOLUTION</p></div>
    </a>

    @if($isTenantSupervisor)
        <div class="shrink-0 border-t border-white/10 px-3 pb-3 pt-3">
            <p class="mb-2 px-3 text-[9px] font-bold uppercase tracking-widest text-[#85dbb7]">Menu Utama</p>
            <a href="{{ route('employees.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10">Karyawan</a>
        </div>
    @else
    <div class="shrink-0 border-t border-white/10 px-3 pb-3 pt-3">
        <p class="mb-2 px-3 text-[9px] font-bold uppercase tracking-widest text-[#85dbb7]">Menu Utama</p>
        <a href="{{ route('dashboard') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold {{ request()->routeIs('dashboard') ? 'bg-[#0d9488] text-white shadow-sm' : 'text-[#d8f6e8] hover:bg-white/10' }}">
            <span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">D</span>Dashboard
        </a>
        <details class="mb-1" @if(request()->routeIs('master.*', 'products.*', 'suppliers.*')) open @endif>
            <summary class="flex h-9 cursor-pointer list-none items-center justify-between rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10">
                Data Master <span>⌄</span>
            </summary>
            <div class="ml-4 space-y-1 border-l border-white/20 py-1 pl-2">
                <a href="{{ route('master.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Kategori</a>
                <a href="{{ route('products.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Produk</a>
                <a href="{{ route('suppliers.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Supplier</a>
            </div>
        </details>
        <details class="mb-1" @if(request()->routeIs('dining-tables.*', 'inventory.*', 'purchases.*', 'crm.*', 'employees.*', 'reports.*', 'settings.*', 'transactions.*', 'account-users.*')) open @endif>
            <summary class="flex h-9 cursor-pointer list-none items-center justify-between rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10">
                Operasional <span>⌄</span>
            </summary>
            <div class="ml-4 space-y-1 border-l border-white/20 py-1 pl-2">
                <a href="{{ route('dining-tables.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">{{ 'Meja & QR Pelanggan' }}</a>
                <a href="{{ route('inventory.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Inventory</a>
                <a href="{{ route('purchases.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Pembelian Barang</a>
                <a href="{{ route('crm.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">CRM</a>
                <a href="{{ route('employees.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Karyawan</a>
                @if(auth()->user()->role?->slug === 'tenant-owner')
                    <a href="{{ route('account-users.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Akun Pengguna</a>
                @endif
                <a href="{{ route('transactions.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Riwayat Transaksi</a>
                <a href="{{ route('reports.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Laporan</a>
                <a href="{{ route('settings.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Pengaturan</a>
            </div>
        </details>
        @if(auth()->user()->role?->slug === 'tenant-owner')
            <a href="{{ route('subscription.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10">
                <span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">B</span>Pembayaran Paket
            </a>
        @endif
    </div>

    <div class="shrink-0 border-t border-white/10 px-3 py-3">
        <p class="mb-2 px-3 text-[9px] font-bold uppercase tracking-widest text-[#85dbb7]">Fitur Tambahan</p>
        @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
            <a href="{{ route('tenants.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">F</span>Pengelolaan Tenant</a>
            <a href="{{ route('subscription-plans.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">P</span>Kelola Paket Langganan</a>
            <a href="{{ route('subscription-payments.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">V</span>Verifikasi Pembayaran</a>
        @endif
        <a href="{{ route('reservations.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">R</span>Reservasi</a>
        <a href="{{ route('loyalty.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">L</span>Program Loyalitas</a>
        <a href="{{ route('gift-cards.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">G</span>Gift Card</a>
        <a href="{{ route('vouchers.index') }}" class="mb-1 flex h-9 items-center gap-3 rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10"><span class="grid h-5 w-5 place-items-center rounded border border-white/30 text-[10px]">V</span>Voucher</a>
        <button class="mt-1 flex h-9 w-full items-center justify-between rounded-lg px-3 text-xs font-semibold text-[#d8f6e8] hover:bg-white/10" @click="extra=!extra"><span>••• Lainnya</span><span x-text="extra?'⌃':'⌄'"></span></button>
        <div x-show="extra" x-cloak class="mt-1 space-y-1 rounded-lg bg-black/10 p-2">
            @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
                <a href="{{ route('foodcourts.index') }}" class="block rounded-md px-3 py-2 text-xs text-[#d8f6e8] hover:bg-white/10">Foodcourt</a>
            @endif
        </div>
    </div>
    @endif

    <div class="mt-auto shrink-0 px-3 pb-4">
        @if(auth()->user()->role?->slug === 'tenant-owner')
            <div class="rounded-xl bg-[#0d766d] p-3">
                <p class="text-xs font-bold">Bless POS <span class="text-amber-300">Langganan</span></p>
                <p class="mt-2 text-xs font-semibold text-[#d8f6e8]">Pilih paket sesuai kebutuhan</p>
                <a href="{{ route('subscription.index') }}" class="mt-3 block w-full rounded-lg bg-[#c2efdd] py-2 text-center text-[10px] font-bold text-[#142d4e] hover:bg-[#e7f7f0]">Lihat Paket →</a>
            </div>
        @endif
        <div class="mt-3 flex items-center justify-between px-1 text-[9px] text-[#85dbb7]">
            <span>v1.0.0 • 2026 Bless POS</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-[9px] font-bold text-white hover:text-red-200" title="Keluar dari akun">Keluar</button>
            </form>
        </div>
    </div>
</aside>

<nav class="sticky top-0 z-40 flex h-14 items-center border-b border-[#8fbeaa] bg-[#c2efdd] px-4 lg:hidden" x-data="{ open:false }">
    <a href="{{ $isTenantSupervisor ? route('employees.index') : route('dashboard') }}" class="flex items-center gap-2 font-black text-[#0d766d]">
        <x-application-logo class="h-8 w-8 rounded-md object-contain" />
        Bless POS
    </a>
    <button @click="open=!open" class="ml-auto rounded-lg border px-3 py-2">☰</button>
    <div x-show="open" class="absolute left-0 right-0 top-14 max-h-[calc(100vh_-_3.5rem)] overflow-y-auto border-b border-[#8fbeaa] bg-[#e7f7f0] p-3 shadow-lg">
        <div class="grid grid-cols-2 gap-2 text-sm">
            @if($isTenantSupervisor)
                <a href="{{ route('employees.index') }}" class="rounded-lg px-3 py-2">Karyawan</a>
            @else
            <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2">Dashboard</a>
        <details class="col-span-2 rounded-lg border border-[#b4ebd2] px-3 py-2">
            <summary class="cursor-pointer font-semibold">Data Master</summary>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <a href="{{ route('master.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Kategori</a>
                <a href="{{ route('products.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Produk</a>
                <a href="{{ route('suppliers.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Supplier</a>
            </div>
        </details>
        <details class="col-span-2 rounded-lg border border-[#b4ebd2] px-3 py-2">
            <summary class="cursor-pointer font-semibold">Operasional</summary>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <a href="{{ route('dining-tables.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Meja & QR Pelanggan</a>
                <a href="{{ route('inventory.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Inventory</a>
                <a href="{{ route('purchases.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Pembelian</a>
                <a href="{{ route('crm.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">CRM</a>
                <a href="{{ route('employees.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Karyawan</a>
                @if(auth()->user()->role?->slug === 'tenant-owner')
                    <a href="{{ route('account-users.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Akun Pengguna</a>
                @endif
                <a href="{{ route('transactions.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Riwayat Transaksi</a>
                <a href="{{ route('reports.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Laporan</a>
                <a href="{{ route('settings.index') }}" class="rounded-lg bg-[#d8f6e8] px-3 py-2">Pengaturan</a>
            </div>
        </details>
            <a href="{{ route('reservations.index') }}" class="rounded-lg px-3 py-2">Reservasi</a>
            <a href="{{ route('loyalty.index') }}" class="rounded-lg px-3 py-2">Program Loyalitas</a>
            <a href="{{ route('gift-cards.index') }}" class="rounded-lg px-3 py-2">Gift Card</a>
            <a href="{{ route('vouchers.index') }}" class="rounded-lg px-3 py-2">Voucher</a>
            @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
                <a href="{{ route('tenants.index') }}" class="rounded-lg px-3 py-2">Pengelolaan Tenant</a>
                <a href="{{ route('foodcourts.index') }}" class="rounded-lg px-3 py-2">Foodcourt</a>
            @endif
            @if(auth()->user()->role?->slug === 'tenant-owner')
                <a href="{{ route('subscription.index') }}" class="rounded-lg px-3 py-2">Pembayaran Paket</a>
            @endif
            @if(in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin']))
                <a href="{{ route('subscription-plans.index') }}" class="rounded-lg px-3 py-2">Kelola Paket Langganan</a>
                <a href="{{ route('subscription-payments.index') }}" class="rounded-lg px-3 py-2">Verifikasi Pembayaran</a>
            @endif
            @endif
            <form method="POST" action="{{ route('logout') }}" class="col-span-2">
                @csrf
                <button type="submit" class="w-full rounded-lg bg-red-50 px-3 py-2 text-left text-sm font-bold text-red-600">Keluar dari Akun</button>
            </form>
        </div>
    </div>
</nav>
