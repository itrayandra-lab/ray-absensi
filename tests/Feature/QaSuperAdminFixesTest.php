<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Perbaikan dari hasil QA Super Admin (QA-SA-001 sampai QA-SA-008). */
class QaSuperAdminFixesTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;
    private Branch $kantor;
    private Branch $siteB;
    private WorkSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->kantor = Branch::create(['name' => 'Kantor A', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $this->siteB = Branch::create(['name' => 'Site B', 'latitude' => -6.3, 'longitude' => 106.9, 'radius_meter' => 100]);
        $this->schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        Carbon::setTestNow(Carbon::parse('2026-12-05 09:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(array $permissions): User
    {
        $user = User::create(['name' => 'Admin', 'email' => uniqid().'@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        // Akses semua cabang: user tanpa cabang dan tanpa izin ini tidak boleh melihat data apa pun
        $permissions = array_merge(['admin.access', 'data.all_branches'], $permissions);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo($permissions);

        return $user;
    }

    private function employee(string $code, array $attrs = []): Employee
    {
        return Employee::create(array_merge([
            'employee_code' => $code, 'name' => 'Karyawan '.$code, 'company_id' => $this->company->id, 'status' => 'Active',
            'branch_id' => $this->kantor->id, 'work_schedule_id' => $this->schedule->id,
        ], $attrs));
    }

    /** QA-SA-006: tabel role menampilkan deskripsi Indonesia, bukan permission key. */
    public function test_role_list_shows_indonesian_permission_descriptions(): void
    {
        $admin = $this->admin(['roles.manage']);
        $role = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $role->givePermissionTo('attendance.logs.edit');

        $this->actingAs($admin)->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Edit log absensi')
            ->assertDontSee('attendance.logs.edit');
    }

    /** QA-SA-002: tiap tab jenis pengajuan menampilkan jumlah yang menunggu. */
    public function test_pengajuan_tabs_show_pending_count_per_type(): void
    {
        $admin = $this->admin(['submissions.review']);
        $employee = $this->employee('E001');
        foreach ([1, 2] as $day) {
            AttendanceCorrection::create([
                'employee_id' => $employee->id, 'work_date' => "2026-11-{$day}", 'type' => 'check_in',
                'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
            ]);
        }

        $this->actingAs($admin)->get(route('admin.pengajuan.index'))
            ->assertOk()
            ->assertViewHas('pendingCounts', ['correction' => 2, 'trip' => 0, 'leave' => 0]);
    }

    /** Persetujuan pengajuan: cabang dari cabang tambahan saat cabang utama kosong, filter tanggal, dan urutan paling lama dulu. */
    public function test_pengajuan_list_shows_permitted_branch_filters_and_oldest_first(): void
    {
        $admin = $this->admin(['submissions.review']);
        $employee = $this->employee('E004', ['branch_id' => null]);
        $employee->permittedBranches()->attach($this->siteB->id);
        // Pengajuan pertama dikirim dua hari lebih awal, jadi harus tampil paling atas
        $older = AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-20', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
        ]);
        AttendanceCorrection::query()->whereKey($older->id)->update(['created_at' => now()->subDays(2)]);
        AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-01', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('admin.pengajuan.index'))
            ->assertOk()
            ->assertSee('Site B')
            ->assertViewHas('items', fn ($p) => $p->first()->work_date->toDateString() === '2026-11-20');

        $this->actingAs($admin)->get(route('admin.pengajuan.index', ['from' => '2026-11-10']))
            ->assertViewHas('items', fn ($p) => $p->total() === 1);
    }

    /** Koreksi: kolom cabang memakai cabang saat absen pada tanggal itu, dan tampil "Belum ada absen" jika tidak ada. */
    public function test_correction_shows_branch_of_that_day_attendance(): void
    {
        $admin = $this->admin(['submissions.review']);
        $employee = $this->employee('E005');
        $employee->permittedBranches()->attach($this->siteB->id);
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->siteB->id, 'work_date' => '2026-11-20',
            'check_in_at' => Carbon::parse('2026-11-20 08:30', 'Asia/Jakarta'), 'status' => 'on_time', 'approval_status' => 'auto',
        ]);
        AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-20', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
        ]);
        AttendanceCorrection::create([
            'employee_id' => $employee->id, 'work_date' => '2026-11-21', 'type' => 'check_in',
            'claimed_check_in' => '08:00', 'reason' => 'Lupa', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->get(route('admin.pengajuan.index', ['type' => 'correction', 'status' => 'all']))
            ->assertOk()
            ->assertSee('Pengajuan Absen')
            ->assertSee('Belum ada absen')
            ->assertViewHas('attendanceBranches', fn ($map) => ($map[$employee->id.'|2026-11-20'] ?? null) === 'Site B'
                && ! array_key_exists($employee->id.'|2026-11-21', $map));
    }

    /** QA-SA-001: kartu Dashboard membuka antrean dengan semua tanggal, sesuai angkanya. */
    public function test_attendance_queue_can_show_all_dates_from_dashboard_card(): void
    {
        $admin = $this->admin(['attendance.review']);
        $employee = $this->employee('E002');
        foreach (['2026-11-28', '2026-11-30'] as $date) {
            Attendance::create([
                'employee_id' => $employee->id, 'branch_id' => $this->kantor->id, 'work_date' => $date,
                'check_in_at' => Carbon::parse($date.' 08:00', 'Asia/Jakarta'), 'status' => 'on_time',
                'approval_status' => 'pending',
            ]);
        }

        // Tanpa tanggal, antrean menunggu menampilkan semua tanggal (sama dengan angka di sidebar)
        $this->actingAs($admin)->get(route('admin.attendances.index', ['filter' => 'pending']))
            ->assertViewHas('allDates', true)
            ->assertViewHas('attendances', fn ($p) => $p->total() === 2);

        // Dengan tanggal eksplisit, hanya tanggal itu yang tampil
        $this->actingAs($admin)->get(route('admin.attendances.index', ['filter' => 'pending', 'date' => '2026-12-05']))
            ->assertViewHas('allDates', false)
            ->assertViewHas('attendances', fn ($p) => $p->total() === 0);

        $this->actingAs($admin)->get(route('admin.attendances.index', ['filter' => 'pending', 'semua_tanggal' => 1]))
            ->assertOk()
            ->assertViewHas('allDates', true)
            ->assertViewHas('attendances', fn ($p) => $p->total() === 2);
    }

    /** QA-SA-007: Log Absensi punya kolom durasi kerja. */
    public function test_attendance_log_shows_work_duration(): void
    {
        $admin = $this->admin(['attendance.logs.view']);
        $employee = $this->employee('E003');
        Attendance::create([
            'employee_id' => $employee->id, 'branch_id' => $this->kantor->id, 'work_date' => '2026-12-04',
            'check_in_at' => Carbon::parse('2026-12-04 08:00', 'Asia/Jakarta'),
            'check_out_at' => Carbon::parse('2026-12-04 17:30', 'Asia/Jakarta'),
            'status' => 'on_time', 'approval_status' => 'auto',
        ]);

        $this->actingAs($admin)->get(route('admin.logs.index', ['from' => '2026-12-04', 'to' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Kerja 9j 30m');
    }

    /** QA-SA-008: filter Cabang dan Divisi di daftar karyawan. */
    public function test_employee_list_filters_by_branch_and_division(): void
    {
        $admin = $this->admin(['employees.manage']);
        $produksi = Division::create(['code' => 'PRD', 'name' => 'Produksi']);
        $marketing = Division::create(['code' => 'MKT', 'name' => 'Marketing']);

        $this->employee('E010', ['branch_id' => $this->kantor->id, 'division_id' => $produksi->id]);
        $this->employee('E011', ['branch_id' => $this->siteB->id, 'division_id' => $marketing->id]);
        $extra = $this->employee('E012', ['branch_id' => $this->kantor->id, 'division_id' => $marketing->id]);
        $extra->permittedBranches()->attach($this->siteB->id);

        $this->actingAs($admin)->get(route('admin.employees.index', ['branch_id' => $this->siteB->id]))
            ->assertViewHas('employees', fn ($p) => $p->total() === 2);

        $this->actingAs($admin)->get(route('admin.employees.index', ['division_id' => $marketing->id]))
            ->assertViewHas('employees', fn ($p) => $p->total() === 2);
    }

    /** Konfirmasi dan pemberitahuan memakai modal bersama, bukan confirm()/alert() bawaan browser. */
    public function test_views_do_not_use_native_confirm_or_alert(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/\b(alert|confirm)\s*\(/', file_get_contents($file->getPathname()), $file->getFilename());
        }

        $admin = $this->admin(['employees.manage']);
        $this->actingAs($admin)->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('id="confirm-dialog"', false);
    }

    /** Sidebar memuat semua menu admin yang sama dengan grid Home (bukan hanya sebagian). */
    public function test_sidebar_lists_every_admin_menu_item(): void
    {
        $admin = $this->admin([
            'submissions.review', 'overtime.review', 'attendance.review', 'attendance.logs.view', 'attendance.lock',
            'reports.view', 'employees.manage', 'announcements.manage', 'attendance.location_events',
            'master.manage', 'branches.manage', 'holidays.manage', 'users.manage', 'roles.manage', 'dashboard.view',
        ]);

        $html = $this->actingAs($admin)->get(route('home'))->getContent();
        preg_match('/<aside.*?<\/aside>/s', $html, $aside);
        $sidebar = $aside[0] ?? '';

        foreach ([
            'admin.pengajuan.index', 'admin.attendances.index', 'admin.logs.index', 'admin.locks.index',
            'admin.reports.index', 'admin.reports.outside', 'admin.employees.index', 'admin.announcements.index',
            'admin.location-events.index', 'admin.branches.index', 'admin.holidays.index', 'admin.users.index', 'admin.roles.index',
        ] as $name) {
            $this->assertStringContainsString(route($name), $sidebar, "Sidebar belum memuat {$name}");
        }
    }

    /** Dashboard punya tautan di sidebar, tidak hanya lewat Profil. */
    public function test_sidebar_links_to_dashboard_for_users_who_can_view_it(): void
    {
        $admin = $this->admin(['dashboard.view']);

        $this->actingAs($admin)->get(route('home'))
            ->assertOk()
            ->assertSee(route('dashboard'), false);
    }
}
