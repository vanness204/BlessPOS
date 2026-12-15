<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class MarkAbsentEmployees extends Command
{
    protected $signature = 'attendance:mark-alpha {--date= : Attendance date to process} {--initialize-today : Create Alpha defaults for today}';

    protected $description = 'Mark active employees without an attendance record as Alpha after 24 hours.';

    public function handle(): int
    {
        try {
            $initializingToday = (bool) $this->option('initialize-today');
            $date = $this->option('date')
                ? Carbon::parse($this->option('date'))->startOfDay()
                : ($initializingToday ? today() : today()->subDay());
        } catch (\Exception $exception) {
            $this->error('Tanggal absensi tidak valid.');

            return self::FAILURE;
        }

        if ($date->greaterThan(today()) || ($date->equalTo(today()) && ! $initializingToday)) {
            $this->error('Tanggal absensi belum memenuhi waktu pemrosesan yang diminta.');

            return self::FAILURE;
        }

        $created = 0;
        Employee::query()
            ->where('is_active', true)
            ->where(function ($query) use ($date) {
                $query->whereNull('hire_date')->orWhereDate('hire_date', '<=', $date);
            })
            ->chunkById(100, function ($employees) use ($date, $initializingToday, &$created): void {
                foreach ($employees as $employee) {
                    $query = Attendance::query()
                        ->where('tenant_id', $employee->tenant_id)
                        ->where('employee_id', $employee->id)
                        ->whereDate('attendance_date', $date->toDateString());
                    $attendance = $query->first();
                    if ($attendance && ! $initializingToday && $attendance->status === 'absent' && ! $attendance->report) {
                        $attendance->update(['status' => 'alpha']);
                        $created++;
                    } elseif (! $attendance) {
                        Attendance::create([
                            'tenant_id' => $employee->tenant_id,
                            'employee_id' => $employee->id,
                            'attendance_date' => $date->toDateString(),
                            'status' => 'alpha',
                        ]);
                        $created++;
                    }
                }
            });

        $this->info("{$created} karyawan ditandai Alpha untuk {$date->toDateString()}.");

        return self::SUCCESS;
    }
}
