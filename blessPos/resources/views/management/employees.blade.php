<x-app-layout>
    @php($isTenantOwner = auth()->user()->role?->slug === 'tenant-owner')
    @php($isTenantSupervisor = auth()->user()->role?->slug === 'tenant-supervisor')
    @php($canManageEmploymentStatus = $isTenantOwner || $isTenantSupervisor)
    @php($employeeColumnCount = 6 + (!$isTenantOwner && !$isTenantSupervisor ? 1 : 0) + (!$isTenantSupervisor ? 2 : 0))
    <x-slot name="header"><div><p class="text-sm text-slate-500">SDM dan kehadiran</p><h1 class="text-2xl font-bold text-slate-900">Karyawan</h1></div></x-slot>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div><p class="font-semibold text-slate-800">Ekspor daftar karyawan</p><p class="text-xs text-slate-500">Unduh data sesuai tenant yang dapat Anda akses.</p></div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('employees.export.excel') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800"><span aria-hidden="true">↓</span> Excel</a>
            <a href="{{ route('employees.export.pdf') }}" class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-800"><span aria-hidden="true">↓</span> PDF</a>
        </div>
    </div>
    @if($errors->any())<div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
    <div class="grid gap-6 {{ $isTenantSupervisor ? 'lg:grid-cols-1' : 'lg:grid-cols-[360px_1fr]' }}">
        @unless($isTenantSupervisor)
        <div class="space-y-6">
            <form method="POST" action="{{ route('employees.store') }}" class="rounded-2xl border bg-white p-5">
                @csrf
                <h2 class="mb-4 font-bold">Tambah Karyawan</h2>
                <div class="space-y-3">
                    @if(!$isTenantOwner)
                        <select name="tenant_id" required class="w-full rounded-lg border-slate-300">
                            <option value="">Pilih tenant</option>
                            @foreach($tenants as $tenant)<option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>{{ $tenant->name }}</option>@endforeach
                        </select>
                        @if($tenants->isEmpty())<p class="text-xs text-amber-700">Belum ada tenant untuk menerima karyawan. Buat tenant terlebih dahulu.</p>@endif
                    @endif
                    <input name="name" value="{{ old('name') }}" required placeholder="Nama karyawan" class="w-full rounded-lg border-slate-300">
                    <select name="position" required class="w-full rounded-lg border-slate-300">
                        @foreach(['Kasir', 'Barista', 'Koki', 'Supervisor', 'Manajer'] as $position)
                            <option value="{{ $position }}" @selected(old('position', 'Kasir') === $position)>{{ $position }}</option>
                        @endforeach
                    </select>
                    <input name="phone" value="{{ old('phone') }}" placeholder="Telepon" class="w-full rounded-lg border-slate-300">
                    <label class="block text-xs font-semibold text-slate-600">Mulai Kerja
                        <input name="hire_date" type="date" value="{{ old('hire_date') }}" class="mt-1 w-full rounded-lg border-slate-300">
                    </label>
                    @if($isTenantOwner)
                        <label class="block text-xs font-semibold text-slate-600">Terakhir Kerja
                            <input name="last_working_date" type="date" value="{{ old('last_working_date') }}" class="mt-1 w-full rounded-lg border-slate-300">
                        </label>
                        <label class="block text-xs font-semibold text-slate-600">Status Kepegawaian
                            <select name="employment_status" class="mt-1 w-full rounded-lg border-slate-300">
                                <option value="newbie" @selected(old('employment_status', 'newbie') === 'newbie')>Newbie</option>
                                <option value="contract" @selected(old('employment_status') === 'contract')>Kontrak</option>
                                <option value="permanent" @selected(old('employment_status') === 'permanent')>Tetap</option>
                            </select>
                        </label>
                    @endif
                    <input name="mobile_pin" type="password" inputmode="numeric" maxlength="6" placeholder="PIN mobile (6 digit, opsional)" class="w-full rounded-lg border-slate-300">
                </div>
                <button @disabled(!$isTenantOwner && $tenants->isEmpty()) class="mt-4 w-full rounded-lg bg-emerald-600 py-2.5 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Simpan</button>
            </form>
            <form method="POST" action="{{ route('attendances.store') }}" class="rounded-2xl border bg-white p-5">
                @csrf
                <h2 class="mb-4 font-bold">Catat Absensi</h2>
                <div class="space-y-3">
                    <select name="employee_id" required class="w-full rounded-lg border-slate-300">@foreach($activeEmployees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }}</option>@endforeach</select>
                    @if($activeEmployees->isEmpty())<p class="text-xs text-amber-700">Aktifkan karyawan terlebih dahulu untuk mencatat absensi.</p>@endif
                    <input name="attendance_date" type="date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border-slate-300">
                    <select name="status" class="w-full rounded-lg border-slate-300"><option value="present">Hadir</option><option value="late">Terlambat</option><option value="alpha">Alpha</option><option value="leave">Izin</option><option value="absent">Tidak hadir</option></select>
                    <div class="grid grid-cols-2 gap-3"><input name="clock_in" type="time" class="rounded-lg border-slate-300"><input name="clock_out" type="time" class="rounded-lg border-slate-300"></div>
                    <textarea name="report" maxlength="2000" placeholder="Laporan wajib untuk status terlambat" class="w-full rounded-lg border-slate-300"></textarea>
                </div>
                <button @disabled($activeEmployees->isEmpty()) class="mt-4 w-full rounded-lg bg-slate-900 py-2.5 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">Simpan Absensi</button>
            </form>
        </div>
        @endunless
        <div class="overflow-x-auto rounded-2xl border bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-500"><tr>
                    @if(!$isTenantOwner && !$isTenantSupervisor)<th class="px-5 py-3">Tenant</th>@endif
                    <th class="px-5 py-3">Nama</th><th class="px-5 py-3">Jabatan</th><th class="px-5 py-3">Mulai Kerja</th><th class="px-5 py-3">Terakhir Kerja</th><th class="px-5 py-3">Status Kepegawaian</th><th class="px-5 py-3">Keaktifan</th>
                    @unless($isTenantSupervisor)<th class="px-5 py-3">PIN Mobile</th><th class="px-5 py-3">Aksi</th>@endunless
                </tr></thead>
                <tbody class="divide-y">
                    @forelse($employees as $employee)
                        <tr>
                            @if(!$isTenantOwner && !$isTenantSupervisor)<td class="px-5 py-4">{{ $employee->tenant->name ?? '-' }}</td>@endif
                            @php($positionBadge = match($employee->position) { 'Kasir' => 'bg-emerald-100 text-emerald-800', 'Barista' => 'bg-sky-100 text-sky-800', 'Koki' => 'bg-amber-100 text-amber-800', 'Supervisor' => 'bg-violet-100 text-violet-800', 'Manajer' => 'bg-pink-100 text-pink-800', default => 'bg-slate-100 text-slate-700' })
                            <td class="px-5 py-4 font-semibold">{{ $employee->name }}</td>
                            <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $positionBadge }}">{{ $employee->position ?: '-' }}</span></td>
                            <td class="px-5 py-4">{{ $employee->hire_date?->format('d M Y') ?: '-' }}</td>
                            <td class="px-5 py-4">
                                @if($canManageEmploymentStatus)
                                    <input form="employee-employment-status-{{ $employee->id }}" name="last_working_date" type="date" value="{{ $employee->last_working_date?->format('Y-m-d') }}" class="min-w-36 rounded-lg border-slate-300 text-xs">
                                @else
                                    {{ $employee->last_working_date?->format('d M Y') ?: '-' }}
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if($canManageEmploymentStatus)
                                    <form id="employee-employment-status-{{ $employee->id }}" method="POST" action="{{ route('employees.employment-status', $employee) }}" class="flex min-w-48 flex-col gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="employment_status" required class="rounded-lg border-slate-300 text-xs">
                                            <option value="contract" @selected($employee->employment_status === 'contract')>Kontrak</option>
                                            <option value="newbie" @selected($employee->employment_status === 'newbie')>Newbie</option>
                                            <option value="permanent" @selected($employee->employment_status === 'permanent')>Tetap</option>
                                        </select>
                                        <button class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white">Simpan status</button>
                                    </form>
                                @else
                                    {{ $employee->employment_status_label }}
                                @endif
                            </td>
                            <td class="px-5 py-4"><span class="rounded-full px-2 py-1 text-xs {{ $employee->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            @unless($isTenantSupervisor)
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('employees.mobile-pin', $employee) }}" class="flex min-w-48 gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input name="mobile_pin" type="password" inputmode="numeric" maxlength="6" required placeholder="6 digit" class="w-24 rounded-lg border-slate-300 text-xs">
                                    <button class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white">Atur</button>
                                </form>
                            </td>
                            <td class="px-5 py-4">
                                <form method="POST" action="{{ route('employees.status', $employee) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="is_active" value="{{ $employee->is_active ? 0 : 1 }}">
                                    <button class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold {{ $employee->is_active ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $employee->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="{{ $employeeColumnCount }}" class="px-5 py-10 text-center text-slate-400">Belum ada karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $employees->links() }}</div>
        </div>
    </div>
    @unless($isTenantSupervisor)
    <section class="mt-6 overflow-x-auto rounded-2xl border bg-white">
        <div class="border-b px-5 py-4"><h2 class="font-bold">Riwayat Absensi</h2></div>
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-slate-500"><tr><th class="px-5 py-3">Tanggal</th><th class="px-5 py-3">Karyawan</th><th class="px-5 py-3">Masuk</th><th class="px-5 py-3">Keluar</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Laporan</th></tr></thead>
            <tbody class="divide-y">
                @forelse($attendance as $record)
                    <tr>
                        <td class="px-5 py-4">{{ $record->attendance_date->format('d M Y') }}</td>
                        <td class="px-5 py-4">{{ $record->employee->name }}</td>
                        <td class="px-5 py-4">{{ $record->clock_in?->format('H:i') ?: '-' }}</td>
                        <td class="px-5 py-4">{{ $record->clock_out?->format('H:i') ?: '-' }}</td>
                        <td class="px-5 py-4">{{ match($record->status) { 'present' => 'Hadir', 'late' => 'Terlambat', 'leave' => 'Izin', 'absent' => 'Tidak hadir', 'alpha' => 'Alpha', default => ucfirst($record->status) } }}</td>
                        <td class="px-5 py-4">{{ $record->report ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat absensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    @endunless
</x-app-layout>
