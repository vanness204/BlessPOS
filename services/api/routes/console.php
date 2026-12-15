<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('attendance:mark-alpha {--date=}', function () {
    if (! Schema::hasTable('attendances') || ! Schema::hasTable('employees')) {
        $this->warn('Tabel absensi atau karyawan belum tersedia.');

        return;
    }
    $targetDate = $this->option('date')
        ? Carbon::parse((string) $this->option('date'))->toDateString()
        : now()->subDay()->toDateString();
    $employees = DB::table('employees')
        ->when(
            Schema::hasColumn('employees', 'status'),
            fn ($query) => $query->where('status', 'active')
        )
        ->when(
            Schema::hasColumn('employees', 'is_active'),
            fn ($query) => $query->where('is_active', true)
        )
        ->get(['id', 'tenant_id', 'outlet_id']);
    $created = 0;
    foreach ($employees as $employee) {
        $key = [
            'tenant_id' => $employee->tenant_id,
            'employee_id' => $employee->id,
            'attendance_date' => $targetDate,
        ];
        if (DB::table('attendances')->where($key)->exists()) {
            continue;
        }
        $row = $key + [
            'status' => 'alpha',
            'notes' => 'Tidak hadir dan tidak memberikan laporan dalam 24 jam.',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('attendances', 'outlet_id') && isset($employee->outlet_id)) {
            $row['outlet_id'] = $employee->outlet_id;
        }
        DB::table('attendances')->insert($row);
        $created++;
    }
    $this->info("Status Alpha dibuat untuk {$created} karyawan.");
})->purpose('Mark employees with no attendance report as Alpha after 24 hours');
