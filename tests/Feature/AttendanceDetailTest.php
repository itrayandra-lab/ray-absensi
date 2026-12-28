<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Detail absensi per karyawan dari halaman Rekap Bulanan. */
class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Branch $branch;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->branch = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
    }

    private function employee(string $code, ?Branch $branch = null): Employee
    {
        return Employee::create([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => ($branch ?? $this->branch)->id, 'work_schedule_id' => $this->schedule->id,
        ]);
    }

    private function admin(array $permissions, ?Branch $branch = null): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE, 'branch_id' => ($branch ?? $this->branch)->id]);
        foreach (array_merge(['admin.access'], $permissions) as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(array_merge(['admin.access'], $permissions));

        return $user;
    }

    public function test_detail_requires_permission(): void
    {
        $employee = $this->employee('E001');

        $this->actingAs($this->admin(['reports.view']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertForbidden();
    }

    public function test_detail_shows_summary_and_real_punch_times(): void
    {
        $employee = $this->employee('E001');
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:20:00', 'check_out_at' => '2026-12-03 17:05:00',
            'status' => Attendance::STATUS_LATE, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Masuk hari kerja')
            ->assertSee('Jumlah telat')
            ->assertSee('08:20')
            ->assertSee('17:05');
    }

    public function test_detail_labels_and_counts_trip_and_leave_days_even_when_punched(): void
    {
        $employee = $this->employee('E009');
        \App\Models\BusinessTrip::create([
            'employee_id' => $employee->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02',
            'destination' => 'Bandung', 'status' => 'approved',
        ]);
        \App\Models\LeaveRequest::create([
            'employee_id' => $employee->id, 'type' => 'sakit', 'start_date' => '2026-12-03', 'end_date' => '2026-12-03', 'status' => 'approved',
        ]);
        \App\Models\LeaveRequest::create([
            'employee_id' => $employee->id, 'type' => 'cuti', 'start_date' => '2026-12-04', 'end_date' => '2026-12-04', 'status' => 'approved',
        ]);
        // Tetap ada absen (status on_time, mis. hasil impor) di hari dinas & sakit
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $date) {
            Attendance::create([
                'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => $date,
                'check_in_at' => "{$date} 08:00:00", 'check_out_at' => "{$date} 17:00:00",
                'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_APPROVED,
            ]);
        }

        [$start, $end] = \App\Services\AttendanceDetailService::period(\Illuminate\Support\Carbon::createFromFormat('Y-m', '2026-12')->startOfMonth());
        $result = app(\App\Services\AttendanceDetailService::class)->build($employee, $start, 'semua', $end, includeFuture: true);
        $byDate = collect($result['days'])->keyBy(fn ($d) => $d['date']->toDateString());

        $this->assertSame('Dinas', $byDate['2026-12-01']['kehadiran']);
        $this->assertSame('Bandung', $byDate['2026-12-01']['destination']);
        $this->assertSame('Sakit', $byDate['2026-12-03']['kehadiran']);
        $this->assertSame('Cuti', $byDate['2026-12-04']['kehadiran']);
        $this->assertSame(2, $result['summary']['dinas']);
        $this->assertSame(2, $result['summary']['izin']);
        $this->assertSame(1, $result['summary']['sakit']);
        $this->assertSame(1, $result['summary']['cuti']);
        $this->assertSame(0, $result['summary']['tepat']); // hari dinas/sakit tidak ikut ketepatan

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Dinas')
            ->assertSee('Bandung')
            ->assertSee('Sakit')
            ->assertSee('Cuti');
    }

    public function test_riwayat_shows_dinas_and_leave_status_in_row_even_when_punched(): void
    {
        $employee = $this->employee('E010');
        $user = User::create(['name' => 'Karyawan E010', 'email' => 'e010@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee->update(['user_id' => $user->id]);
        $trip = \App\Models\BusinessTrip::create([
            'employee_id' => $employee->id, 'start_date' => '2026-12-01', 'end_date' => '2026-12-02',
            'destination' => 'Bandung', 'status' => 'approved',
        ]);
        \App\Models\LeaveRequest::create([
            'employee_id' => $employee->id, 'type' => 'sakit', 'start_date' => '2026-12-03', 'end_date' => '2026-12-03', 'status' => 'approved',
        ]);
        $overtime = \App\Models\OvertimeRequest::create([
            'employee_id' => $employee->id, 'work_date' => '2026-12-03', 'start_time' => '17:00', 'end_time' => '20:00',
            'hours' => 3, 'reason' => 'Selesai pekerjaan', 'status' => 'approved', 'spl_number' => 'SPL/TEST/1',
        ]);
        foreach (['2026-12-01', '2026-12-02', '2026-12-03'] as $date) {
            Attendance::create([
                'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => $date,
                'check_in_at' => "{$date} 08:00:00", 'check_out_at' => "{$date} 17:00:00",
                'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_APPROVED,
            ]);
        }

        // Kolom Status di /history langsung menampilkan Dinas/Sakit walau ada jam absen
        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'semua']))
            ->assertOk()
            ->assertSee('Dinas')
            ->assertSee('Bandung')
            ->assertSee('Sakit')
            // Kartu ringkasan bisa diklik sebagai filter (tab tetap 3: semua/absen/tanpa)
            ->assertSee('filter=dinas', false)
            ->assertSee('filter=sakit', false)
            ->assertDontSee('>Dinas</a>', false);

        // Klik kartu Dinas: hanya baris dinas yang tampil (baris tgl 03 sakit tidak ikut),
        // dan ada link "Tampilkan semua" di teks periode untuk reset filter.
        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'dinas']))
            ->assertOk()
            ->assertSee('Bandung')
            ->assertSee('Tampilkan semua')
            ->assertDontSee('>03</p>', false);

        // Klik kartu Hadir: hari berjam masuk (termasuk dinas & sakit yang tetap absen) tampil
        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'hadir']))
            ->assertOk()
            ->assertSee('Dinas')
            ->assertSee('Sakit');

        // Lembur tampil di barisnya, dan baris pengajuan bisa diklik ke detail pengajuannya
        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'semua']))
            ->assertOk()
            ->assertSee('Lembur')
            ->assertSee('Nomor SPL:')
            ->assertSee('SPL/TEST/1')
            ->assertSee('17:00–20:00')
            ->assertSee(route('pengajuan.submission.show', ['type' => 'trip', 'id' => $trip->id, 'month' => '2026-12']), false)
            ->assertSee(route('pengajuan.submission.show', ['type' => 'overtime', 'id' => $overtime->id, 'month' => '2026-12']), false);

        // Pemilik bisa membuka detail pengajuannya; karyawan lain tidak (404)
        $this->actingAs($user)->get(route('pengajuan.submission.show', ['type' => 'trip', 'id' => $trip->id, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Pengajuan Dinas')
            ->assertSee('Bandung')
            ->assertSee('Kembali ke Riwayat');
        $otherEmployee = $this->employee('E011');
        $otherUser = User::create(['name' => 'Karyawan E011', 'email' => 'e011@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $otherEmployee->update(['user_id' => $otherUser->id]);
        $this->actingAs($otherUser)->get(route('pengajuan.submission.show', ['type' => 'trip', 'id' => $trip->id]))
            ->assertNotFound();

        // Klik kartu Total jam lembur: hanya hari lembur yang tampil
        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'lembur_jam']))
            ->assertOk()
            ->assertSee('17:00–20:00')
            ->assertSee('>03</a>', false);
    }

    public function test_branch_admin_cannot_open_employee_from_other_branch(): void
    {
        $other = Branch::create(['company_id' => $this->company->id, 'name' => 'Kantor B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $employee = $this->employee('E002', $other);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertNotFound();
    }

    public function test_riwayat_uses_payroll_period_too(): void
    {
        $employee = $this->employee('E004');
        $user = User::create(['name' => 'Karyawan E004', 'email' => 'e004@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $employee->update(['user_id' => $user->id]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-26',
            'check_in_at' => '2026-11-26 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-25',
            'check_in_at' => '2026-11-25 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($user)->get(route('riwayat.index', ['month' => '2026-12', 'filter' => 'semua']))
            ->assertOk()
            ->assertSee('Periode absen', false)
            ->assertSee('26 Nov – 25 Des 2026')
            ->assertDontSee('25 Nov 2026');
    }

    public function test_december_period_starts_on_26_november(): void
    {
        $employee = $this->employee('E003');
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-26',
            'check_in_at' => '2026-11-26 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-11-25',
            'check_in_at' => '2026-11-25 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Periode 26 Nov 2026 – 25 Des 2026')
            ->assertSee('name="yr"', false)
            ->assertSee('name="mo"', false)
            ->assertSee('26 Nov 2026')
            ->assertDontSee('25 Nov 2026');
    }

    public function test_detail_has_edit_attendance_page_from_report(): void
    {
        $employee = $this->employee('E004');
        $attendance = Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:20:00', 'check_out_at' => null, 'status' => Attendance::STATUS_LATE,
            'approval_status' => Attendance::APPROVAL_AUTO, 'flag_missing_checkout' => true,
        ]);
        $editor = $this->admin(['reports.view', 'reports.detail', 'attendance.logs.edit']);

        // Action Edit tampil di tabel detail untuk hari yang punya catatan absen
        $this->actingAs($editor)
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee(route('admin.reports.attendance.edit', ['employee' => $employee, 'attendance' => $attendance, 'month' => '2026-12']), false)
            // Hadir tanpa jam pulang: badge warning amber (bukan hijau), dengan tooltip tidak pulang
            ->assertSee('bg-amber-50 text-amber-700', false)
            ->assertSee('Tidak pulang: jam pulang belum tercatat', false);

        // Halaman edit khusus dari report
        $this->actingAs($editor)
            ->get(route('admin.reports.attendance.edit', ['employee' => $employee, 'attendance' => $attendance, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Edit Absensi')
            ->assertSee('08:20', false);

        // Simpan: kembali ke detail report bulan yang sama, perubahan tercatat
        $this->actingAs($editor)->put(route('admin.reports.attendance.update', ['employee' => $employee, 'attendance' => $attendance]), [
            'month' => '2026-12',
            'check_in_at' => '2026-12-03T08:00',
            'check_out_at' => '2026-12-03T17:00',
            'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_APPROVED,
            'approval_note' => 'Dikoreksi admin',
            'edit_reason' => 'Mesin absen error',
        ])->assertRedirect(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']));

        $fresh = $attendance->fresh();
        $this->assertSame('2026-12-03 08:00:00', $fresh->check_in_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-03 17:00:00', $fresh->check_out_at->format('Y-m-d H:i:s'));
        $this->assertFalse((bool) $fresh->flag_missing_checkout);
        $this->assertSame($editor->id, $fresh->edited_by);
        $this->assertSame('Mesin absen error', $fresh->edit_reason);
    }

    public function test_admin_can_add_attendance_for_day_without_record(): void
    {
        $employee = $this->employee('E006');
        $admin = $this->admin(['reports.view', 'reports.detail', 'attendance.logs.edit']);

        // Hari tanpa catatan absen menampilkan action Tambah di tabel detail
        $this->actingAs($admin)
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('attendance/create?date=2026-12-07', false);

        // Halaman tambah absen: tanggal terisi dari baris yang diklik
        $this->actingAs($admin)
            ->get(route('admin.reports.attendance.create', ['employee' => $employee, 'date' => '2026-12-07', 'month' => '2026-12']))
            ->assertOk()
            ->assertSee('Tambah Absen')
            ->assertSee('2026-12-07', false);

        // Simpan: catatan baru dibuat approved, tercatat dibuat admin, kembali ke detail
        $this->actingAs($admin)->post(route('admin.reports.attendance.store', $employee), [
            'month' => '2026-12',
            'work_date' => '2026-12-07',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_APPROVED,
            'approval_note' => '',
            'edit_reason' => 'Karyawan lupa Work On',
        ])->assertRedirect(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']));

        $created = Attendance::where('employee_id', $employee->id)->whereDate('work_date', '2026-12-07')->first();
        $this->assertNotNull($created);
        $this->assertSame('2026-12-07 08:00:00', $created->check_in_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-07 17:00:00', $created->check_out_at->format('Y-m-d H:i:s'));
        $this->assertSame($admin->id, $created->edited_by);
        $this->assertSame('Karyawan lupa Work On', $created->edit_reason);

        // Tanggal yang sama tidak bisa ditambah dua kali
        $this->actingAs($admin)->post(route('admin.reports.attendance.store', $employee), [
            'work_date' => '2026-12-07', 'check_in' => '09:00', 'check_out' => '17:00',
            'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_APPROVED,
            'edit_reason' => 'Percobaan duplikat',
        ])->assertSessionHasErrors('work_date');
        $this->assertSame(1, Attendance::where('employee_id', $employee->id)->whereDate('work_date', '2026-12-07')->count());
    }

    public function test_add_attendance_requires_logs_edit_permission_and_past_date(): void
    {
        $employee = $this->employee('E007');
        $viewer = $this->admin(['reports.view', 'reports.detail']);

        $this->actingAs($viewer)
            ->get(route('admin.reports.attendance.create', ['employee' => $employee, 'date' => '2026-12-07']))
            ->assertForbidden();

        $admin = $this->admin(['reports.view', 'reports.detail', 'attendance.logs.edit']);
        $this->actingAs($admin)->post(route('admin.reports.attendance.store', $employee), [
            'work_date' => now()->addDay()->toDateString(), 'check_in' => '08:00', 'check_out' => '17:00',
            'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_APPROVED,
            'edit_reason' => 'Tanggal masa depan',
        ])->assertSessionHasErrors('work_date');
    }

    public function test_detail_shows_all_dates_in_period_including_future(): void
    {
        $employee = $this->employee('E008');
        $futureMonth = now()->addMonthNoOverflow()->format('Y-m');
        [$periodStart, $periodEnd] = \App\Services\AttendanceDetailService::period(\Illuminate\Support\Carbon::createFromFormat('Y-m', $futureMonth)->startOfMonth());

        // Halaman detail report menampilkan tanggal terakhir periode walau masih masa depan
        $this->actingAs($this->admin(['reports.view', 'reports.detail']))
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => $futureMonth]))
            ->assertOk()
            ->assertSee($periodEnd->translatedFormat('d M Y'))
            ->assertSee('Belum absen');

        // Service: includeFuture menampilkan seluruh hari periode; masa depan tidak ikut ringkasan
        $service = app(\App\Services\AttendanceDetailService::class);
        $all = $service->build($employee, $periodStart, 'semua', $periodEnd, includeFuture: true);
        $this->assertSame((int) $periodStart->diffInDays($periodEnd) + 1, count($all['days']));
        $this->assertSame(0, $all['summary']['tanpa']);
        $future = collect($all['days'])->firstWhere(fn ($d) => $d['date']->isSameDay($periodEnd));
        $this->assertSame('Belum absen', $future['kehadiran']);
        $this->assertFalse($future['noPunch']);

        // Tanpa includeFuture (pemakai lain seperti riwayat/export) tetap berhenti di hari ini
        $default = $service->build($employee, $periodStart, 'semua', $periodEnd);
        $this->assertLessThan(count($all['days']), count($default['days']));
    }

    public function test_edit_attendance_from_report_requires_logs_edit_permission(): void
    {
        $employee = $this->employee('E005');
        $attendance = Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->branch->id, 'work_date' => '2026-12-03',
            'check_in_at' => '2026-12-03 08:00:00', 'status' => Attendance::STATUS_ON_TIME, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);
        $viewer = $this->admin(['reports.view', 'reports.detail']);

        // Tanpa attendance.logs.edit: link Edit tidak tampil dan halaman edit terlarang
        $this->actingAs($viewer)
            ->get(route('admin.reports.detail', ['employee' => $employee, 'month' => '2026-12']))
            ->assertOk()
            ->assertDontSee(route('admin.reports.attendance.edit', ['employee' => $employee, 'attendance' => $attendance, 'month' => '2026-12']), false);
        $this->actingAs($viewer)
            ->get(route('admin.reports.attendance.edit', ['employee' => $employee, 'attendance' => $attendance]))
            ->assertForbidden();
    }
}