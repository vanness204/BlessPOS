<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AttendanceHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_day_starts_with_alpha_and_attendance_updates_the_default(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Karyawan Default',
            'position' => 'Kasir',
            'is_active' => true,
        ]);

        $this->assertSame(0, Artisan::call('attendance:mark-alpha', ['--initialize-today' => true]));
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => today()->toDateTimeString(),
            'status' => 'alpha',
        ]);

        $this->actingAs($user)->post(route('attendances.store'), [
            'employee_id' => $employee->id,
            'attendance_date' => today()->toDateString(),
            'clock_in' => '08:00',
            'status' => 'present',
        ])->assertRedirect();
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => today()->toDateTimeString(),
            'status' => 'present',
        ]);
    }

    public function test_late_attendance_requires_a_report_and_is_shown_in_history(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Karyawan Terlambat',
            'position' => 'Kasir',
            'is_active' => true,
        ]);
        $this->actingAs($user);

        $attendance = [
            'employee_id' => $employee->id,
            'attendance_date' => today()->toDateString(),
            'status' => 'late',
            'clock_in' => '09:15',
        ];
        $this->post(route('attendances.store'), $attendance)
            ->assertSessionHasErrors('report');

        $this->post(route('attendances.store'), $attendance + ['report' => 'Kendala transportasi'])
            ->assertRedirect();
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'status' => 'late',
            'report' => 'Kendala transportasi',
        ]);
        $this->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Riwayat Absensi')
            ->assertSee('Karyawan Terlambat')
            ->assertSee('Kendala transportasi');
    }

    public function test_alpha_command_creates_missing_attendance_once_after_day_is_complete(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $absentEmployee = Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Karyawan Alpha',
            'position' => 'Kasir',
            'is_active' => true,
        ]);
        $presentEmployee = Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Karyawan Hadir',
            'position' => 'Kasir',
            'is_active' => true,
        ]);
        Attendance::create([
            'tenant_id' => $user->tenant_id,
            'employee_id' => $presentEmployee->id,
            'attendance_date' => Carbon::yesterday()->toDateString(),
            'status' => 'present',
        ]);

        $date = Carbon::yesterday()->toDateString();
        $this->assertSame(0, Artisan::call('attendance:mark-alpha', ['--date' => $date]));
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $absentEmployee->id,
            'attendance_date' => Carbon::parse($date)->toDateTimeString(),
            'status' => 'alpha',
        ]);
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $presentEmployee->id,
            'attendance_date' => Carbon::parse($date)->toDateTimeString(),
            'status' => 'present',
        ]);
        $attendanceCount = Attendance::whereDate('attendance_date', $date)->count();
        $this->assertSame(0, Artisan::call('attendance:mark-alpha', ['--date' => $date]));
        $this->assertSame($attendanceCount, Attendance::whereDate('attendance_date', $date)->count());
        $this->assertSame(
            1,
            Attendance::where('employee_id', $absentEmployee->id)
                ->whereDate('attendance_date', $date)
                ->count()
        );
    }
}
