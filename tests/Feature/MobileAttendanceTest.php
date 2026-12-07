<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MobileAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['company_id' => $company->id, 'name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $this->user = User::create(['name' => 'Karyawan', 'email' => 'k@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $this->employee = Employee::create([
            'employee_code' => 'E001', 'name' => 'Budi', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $branch->id, 'work_schedule_id' => $schedule->id, 'user_id' => $this->user->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_attendance_menu_shows_own_monthly_recap(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta')); // Senin
        Attendance::create([
            'employee_id' => $this->employee->id, 'branch_id' => $this->employee->branch_id,
            'work_date' => '2026-11-30', 'check_in_at' => Carbon::parse('2026-11-30 08:30:00', 'Asia/Jakarta'),
            'status' => Attendance::STATUS_LATE, 'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($this->user)->get(route('riwayat.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Riwayat Absensi')
            ->assertSee('Terlambat');

        // "Tidak absen" juga ada di legenda status, jadi hanya dicek di bagian daftar harian
        $html = $this->actingAs($this->user)->get(route('riwayat.index', ['month' => '2026-11']))->getContent();
        $listStart = strpos($html, '<section class="card divide-y divide-slate-100 overflow-hidden">');
        $this->assertNotFalse($listStart, 'Bagian daftar harian tidak ditemukan.');
        $this->assertStringNotContainsString('Tidak absen', substr($html, $listStart));

        // Filter "Tanpa absen" menampilkan hari yang kosong, bukan sebagai Alpha
        $this->actingAs($this->user)->get(route('riwayat.index', ['month' => '2026-11', 'filter' => 'tanpa']))
            ->assertOk()
            ->assertSee('Alpa');
    }

    public function test_bottom_navigation_is_rendered_with_four_menus(): void
    {
        $response = $this->actingAs($this->user)->get(route('home'));

        $response->assertOk()
            ->assertSee('aria-label="Menu utama"', false)
            ->assertSee('>Home<', false)
            ->assertSee('>Absensi<', false)
            ->assertSee('>Pengajuan<', false)
            ->assertSee('>Profil<', false);
    }

    public function test_check_in_rejects_gallery_images_that_are_not_jpeg(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));

        $this->actingAs($this->user)->post(route('absen.check-in'), [
            'latitude' => -6.2, 'longitude' => 106.8,
            'photo' => UploadedFile::fake()->image('galeri.png'),
        ])->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_accepts_camera_jpeg(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));

        $this->actingAs($this->user)->post(route('absen.check-in'), [
            'latitude' => -6.2, 'longitude' => 106.8,
            'photo' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('attendances', 1);
    }
}
