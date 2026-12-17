<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Hasil review pengajuan masuk ke daftar notifikasi karyawan. */
class SubmissionDecisionNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_correction_notifies_employee(): void
    {
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['company_id' => $company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');

        $employeeUser = User::create(['name' => 'Karyawan', 'email' => 'k@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee = Employee::create([
            'employee_code' => 'E001', 'name' => 'Karyawan E001', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id, 'user_id' => $employeeUser->id,
        ]);
        $correction = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-03', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
        ]);

        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        foreach (['admin.access', 'submissions.review', 'data.all_branches'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $admin->givePermissionTo(['admin.access', 'submissions.review', 'data.all_branches']);

        $this->actingAs($admin)
            ->post(route('admin.pengajuan.decide', ['type' => 'correction', 'id' => $correction->id]), [
                'decision' => 'rejected', 'note' => 'Bukti tidak lengkap',
            ])
            ->assertRedirect();

        $notification = $employeeUser->fresh()->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('Pengajuan koreksi absen ditolak', $notification->data['title']);
        $this->assertSame('Catatan admin: Bukti tidak lengkap', $notification->data['body']);
    }
}