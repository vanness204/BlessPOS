<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Karyawan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        p { margin: 4px 0; color: #64748b; }
        table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        th, td { padding: 7px; border: 1px solid #cbd5e1; text-align: left; }
        th { background: #f1f5f9; }
        .position { display: inline-block; padding: 3px 7px; border-radius: 8px; font-weight: bold; }
        .position-kasir { background: #d1fae5; color: #065f46; }
        .position-barista { background: #e0f2fe; color: #075985; }
        .position-koki { background: #fef3c7; color: #92400e; }
        .position-supervisor { background: #ede9fe; color: #5b21b6; }
        .position-manajer { background: #fce7f3; color: #9d174d; }
        .position-other { background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>
    <h1>Daftar Karyawan BlessPOS</h1>
    <p>Dibuat: {{ now()->format('d-m-Y H:i') }} · Total karyawan: {{ $employees->count() }}</p>
    <table>
        <thead>
            <tr>
                <th>Tenant</th>
                <th>Nama</th>
                <th>Jabatan</th>
                <th>Telepon</th>
                <th>Mulai Kerja</th>
                <th>Terakhir Kerja</th>
                <th>Status Kepegawaian</th>
                <th>Keaktifan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $employee)
                @php($positionClass = match($employee->position) { 'Kasir' => 'position-kasir', 'Barista' => 'position-barista', 'Koki' => 'position-koki', 'Supervisor' => 'position-supervisor', 'Manajer' => 'position-manajer', default => 'position-other' })
                <tr>
                    <td>{{ $employee->tenant?->name ?? '-' }}</td>
                    <td>{{ $employee->name }}</td>
                    <td><span class="position {{ $positionClass }}">{{ $employee->position ?: '-' }}</span></td>
                    <td>{{ $employee->phone ?: '-' }}</td>
                    <td>{{ $employee->hire_date?->format('d-m-Y') ?: '-' }}</td>
                    <td>{{ $employee->last_working_date?->format('d-m-Y') ?: '-' }}</td>
                    <td>{{ $employee->employment_status_label }}</td>
                    <td>{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada data karyawan.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>