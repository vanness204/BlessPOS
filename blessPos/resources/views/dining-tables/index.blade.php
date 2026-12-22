<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm text-slate-500">Pengaturan Outlet</p>
            <h1 class="text-2xl font-bold text-slate-900">Meja & QR Pelanggan</h1>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Tambah lantai dan meja</h2>
            <p class="mt-1 text-sm text-slate-500">Buat meja sesuai jumlah yang dibutuhkan. Setiap meja mendapat QR unik untuk pemesanan pelanggan.</p>
            <form method="POST" action="{{ route('dining-tables.store') }}" class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                @csrf
                @if($tenants->count() > 1)
                    <label class="text-sm font-medium text-slate-700">Tenant
                        <select id="create-tenant-select" name="tenant_id" required class="mt-1 w-full rounded-lg border-slate-300">
                            @foreach($tenants as $tenant)
                                <option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if($outlets->isNotEmpty())
                    <label class="text-sm font-medium text-slate-700">Outlet (opsional)
                        <select id="create-outlet-select" name="outlet_id" class="mt-1 w-full rounded-lg border-slate-300">
                            <option value="">Semua outlet</option>
                            @foreach($outlets as $outlet)
                                <option value="{{ $outlet->id }}" data-tenant-id="{{ $outlet->tenant_id }}" @selected(old('outlet_id') == $outlet->id)>{{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="text-sm font-medium text-slate-700">Lantai
                    <input name="floor" value="{{ old('floor', 'Lantai 1') }}" maxlength="80" required placeholder="Contoh: Lantai 1" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="text-sm font-medium text-slate-700">Nama / nomor meja
                    <input name="table_number" value="{{ old('table_number') }}" maxlength="80" required placeholder="Contoh: A1" class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <label class="text-sm font-medium text-slate-700">Kapasitas orang
                    <input type="number" name="capacity" value="{{ old('capacity', 4) }}" min="1" max="500" required class="mt-1 w-full rounded-lg border-slate-300">
                </label>
                <div class="md:col-span-2 xl:col-span-5">
                    <button class="rounded-lg bg-violet-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-violet-800">Tambah Meja</button>
                </div>
            </form>
            @if($errors->any())
                <p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Peta meja</h2>
                    <p class="text-sm text-slate-500">Pilih QR untuk dicetak. Meja berstatus terisi memiliki sesi aktif.</p>
                </div>
                <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cetak halaman</button>
            </div>
            @if($tables->isEmpty())
                <p class="mt-5 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada meja. Tambahkan lantai dan meja di atas.</p>
            @else
                <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($tables as $table)
                        @php($session = $sessions->firstWhere('dining_table_id', $table->id))
                        @php($qrUrl = $websiteBaseUrl.route('customer-order.show', ['token' => $table->qr_token], false))
                        <article class="rounded-xl border {{ $session ? 'border-amber-300 bg-amber-50/40' : 'border-emerald-200 bg-emerald-50/30' }} p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-bold text-slate-900">{{ $table->floor }} · Meja {{ $table->table_number }}</h3>
                                    <p class="mt-1 text-xs text-slate-500">{{ $table->tenant_name }} · Kapasitas {{ $table->capacity }} orang</p>
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $table->is_active ? ($session ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') : 'bg-slate-200 text-slate-600' }}">
                                    {{ ! $table->is_active ? 'Nonaktif' : ($session ? 'Terisi' : 'Kosong') }}
                                </span>
                            </div>
                            @if($session)
                                <p class="mt-2 text-xs text-slate-600">{{ $session->customer_count }} pelanggan · Mulai {{ \Illuminate\Support\Carbon::parse($session->opened_at)->format('H:i') }} · Rp {{ number_format($session->total_amount, 0, ',', '.') }}</p>
                                <form method="POST" action="{{ route('dining-tables.sessions.close', $session->id) }}" class="mt-2" onsubmit="return confirm('Kosongkan meja ini?')">
                                    @csrf
                                    <button class="rounded-md bg-amber-600 px-3 py-1.5 text-xs font-bold text-white">Kosongkan Meja</button>
                                </form>
                            @endif
                            <div class="mt-4 flex gap-4 border-t border-slate-200 pt-4">
                                @if($table->is_active)
                                    <img src="{{ route('dining-tables.qr', $table->id) }}" alt="QR pemesanan meja {{ $table->table_number }}" class="h-28 w-28 rounded-lg border bg-white p-1">
                                @else
                                    <div class="grid h-28 w-28 place-items-center rounded-lg border bg-slate-100 text-center text-xs text-slate-500">QR nonaktif</div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold text-slate-600">Link pemesanan pelanggan</p>
                                    <a href="{{ $qrUrl }}" target="_blank" rel="noopener" class="mt-1 block break-all text-xs text-violet-700 underline">{{ $qrUrl }}</a>
                                    <a href="{{ route('dining-tables.qr', $table->id) }}" target="_blank" rel="noopener" class="mt-3 inline-block rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">Buka QR</a>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('dining-tables.update', $table->id) }}" class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-200 pt-4">
                                @csrf
                                @method('PUT')
                                <label class="text-xs font-semibold text-slate-600">Lantai
                                    <input name="floor" value="{{ $table->floor }}" required maxlength="80" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                </label>
                                <label class="text-xs font-semibold text-slate-600">Nomor meja
                                    <input name="table_number" value="{{ $table->table_number }}" required maxlength="80" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                </label>
                                <label class="text-xs font-semibold text-slate-600">Kapasitas
                                    <input type="number" name="capacity" value="{{ $table->capacity }}" min="1" max="500" required class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                </label>
                                @if($outlets->where('tenant_id', $table->tenant_id)->isNotEmpty())
                                    <label class="text-xs font-semibold text-slate-600">Outlet
                                        <select name="outlet_id" class="mt-1 w-full rounded-md border-slate-300 text-sm">
                                            <option value="">Semua outlet</option>
                                            @foreach($outlets->where('tenant_id', $table->tenant_id) as $outlet)
                                                <option value="{{ $outlet->id }}" @selected($table->outlet_id == $outlet->id)>{{ $outlet->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                @endif
                                <label class="col-span-2 flex items-center gap-2 text-xs font-semibold text-slate-600">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($table->is_active) class="rounded border-slate-300 text-violet-700">
                                    Aktif menerima pesanan QR
                                </label>
                                <button class="col-span-2 rounded-md bg-slate-800 px-3 py-2 text-xs font-bold text-white">Simpan Pengaturan</button>
                            </form>
                            <form method="POST" action="{{ route('dining-tables.destroy', $table->id) }}" class="mt-2" onsubmit="return confirm('Hapus atau nonaktifkan meja ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-xs font-semibold text-red-600 underline">Hapus meja</button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Pesanan QR pelanggan</h2>
            <p class="mt-1 text-sm text-slate-500">Kasir dan barista dapat menerima, memproses, atau menolak pesanan QR di aplikasi mobile. Kasir juga dapat membayar pesanan dari Dashboard.</p>
            @forelse($orders as $order)
                @php($transitions = ['pending' => ['accepted' => 'Terima', 'rejected' => 'Tolak'], 'accepted' => ['preparing' => 'Mulai dibuat', 'rejected' => 'Tolak'], 'preparing' => ['ready' => 'Siap disajikan', 'rejected' => 'Tolak'], 'ready' => ['completed' => 'Selesai', 'rejected' => 'Tolak']])
                <article class="mt-4 rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-slate-900">{{ $order->order_number }} · {{ $order->floor }} / Meja {{ $order->table_number }}</h3>
                            <p class="mt-1 text-xs text-slate-500">{{ $order->customer_name ?: 'Pelanggan' }} · {{ \Illuminate\Support\Carbon::parse($order->created_at)->format('d/m/Y H:i') }} · Status: {{ ucfirst($order->status) }}</p>
                            @if($order->notes)<p class="mt-2 text-sm text-slate-700">Catatan: {{ $order->notes }}</p>@endif
                            <ul class="mt-2 space-y-1 text-sm text-slate-700">
                                @foreach($orderItems->get($order->id, []) as $item)
                                    <li>{{ $item->quantity }} × {{ $item->product_name }} — Rp {{ number_format($item->line_total, 0, ',', '.') }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-2 font-bold {{ $order->payment_status === 'paid' ? 'text-emerald-700' : 'text-violet-800' }}">
                                Total pesanan: Rp {{ number_format($order->total_amount, 0, ',', '.') }} ·
                                {{ $order->payment_status === 'paid' ? 'Sudah dibayar' : 'Belum dibayar di kasir' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($transitions[$order->status] ?? [] as $status => $label)
                                <form method="POST" action="{{ route('customer-qr-orders.status', $order->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $status }}">
                                    <button class="rounded-lg {{ $status === 'rejected' ? 'bg-red-600' : 'bg-violet-700' }} px-3 py-2 text-xs font-bold text-white">{{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </article>
            @empty
                <p class="mt-4 rounded-xl bg-slate-50 p-5 text-center text-sm text-slate-500">Belum ada pesanan QR yang perlu diproses.</p>
            @endforelse
        </section>
    </div>
    <script>
        const createTenantSelect = document.getElementById('create-tenant-select');
        const createOutletSelect = document.getElementById('create-outlet-select');
        if (createTenantSelect && createOutletSelect) {
            const filterOutlets = () => {
                for (const option of createOutletSelect.options) {
                    if (!option.dataset.tenantId) continue;
                    option.hidden = option.dataset.tenantId !== createTenantSelect.value;
                    if (option.hidden && option.selected) createOutletSelect.value = '';
                }
            };
            createTenantSelect.addEventListener('change', filterOutlets);
            filterOutlets();
        }
    </script>
</x-app-layout>
