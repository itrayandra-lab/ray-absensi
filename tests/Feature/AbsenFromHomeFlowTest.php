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

/** Alur absen dari Home: cek lokasi, lalu foto, lalu kembali ke Home. */
class AbsenFromHomeFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Employee $employee;
    private Branch $kantor;

    protected function setUp(): void
    {
        parent::setUp();

        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $this->kantor = Branch::create(['company_id' => $company->id, 'name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $schedule = WorkSchedule::withDays(['name' => 'Pabrik', 'late_tolerance_minutes' => 0], [1, 2, 3, 4, 5], '08:00', '17:00');
        $this->user = User::create(['name' => 'Karyawan', 'email' => 'k@test.id', 'password' => 'password', 'role' => User::ROLE_EMPLOYEE]);
        $this->employee = Employee::create([
            'employee_code' => 'E001', 'name' => 'Budi', 'company_id' => $company->id, 'status' => 'Active',
            'branch_id' => $this->kantor->id, 'work_schedule_id' => $schedule->id, 'user_id' => $this->user->id,
        ]);
        $this->employee->permittedBranches()->attach($this->kantor->id);

        Carbon::setTestNow(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta')); // Senin
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_home_check_in_card_links_to_location_check(): void
    {
        $this->actingAs($this->user)->get(route('home'))
            ->assertOk()
            ->assertSee(route('absen.lokasi', 'check_in'), false)
            ->assertSee(route('absen.lokasi', 'check_out'), false);
    }

    public function test_location_inside_radius_goes_to_photo_page(): void
    {
        $this->actingAs($this->user)->post(route('absen.lokasi.verify', 'check_in'), ['latitude' => -6.2, 'longitude' => 106.8])
            ->assertRedirect(route('absen.foto', 'check_in'))
            ->assertSessionHas('absen_lokasi.jenis', 'check_in');

        $this->assertDatabaseCount('attendances', 0); // belum disimpan sebelum foto
    }

    public function test_location_outside_radius_shows_error_page(): void
    {
        $response = $this->actingAs($this->user)->post(route('absen.lokasi.verify', 'check_in'), ['latitude' => -6.3, 'longitude' => 106.9]);
        $response->assertRedirect(route('absen.lokasi.gagal'));

        $this->actingAs($this->user)->get(route('absen.lokasi.gagal'))
            ->assertOk()
            ->assertSee('Di luar lokasi absensi')
            ->assertSee('di luar radius Kantor');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_gps_failure_shows_location_not_found_page(): void
    {
        $this->actingAs($this->user)->get(route('absen.lokasi.gagal', ['jenis' => 'check_in', 'alasan' => 'gps']))
            ->assertOk()
            ->assertSee('Lokasi belum terdeteksi');
    }

    public function test_photo_page_needs_location_check_first(): void
    {
        $this->actingAs($this->user)->get(route('absen.foto', 'check_in'))
            ->assertRedirect(route('absen.lokasi', 'check_in'));
    }

    public function test_photo_page_opens_after_location_is_verified(): void
    {
        $this->actingAs($this->user)->post(route('absen.lokasi.verify', 'check_in'), ['latitude' => -6.2, 'longitude' => 106.8]);

        $this->actingAs($this->user)->get(route('absen.foto', 'check_in'))
            ->assertOk()
            ->assertSee('action="'.route('absen.check-in').'"', false);
    }

    public function test_photo_submit_saves_attendance_and_returns_home(): void
    {
        $this->actingAs($this->user)->post(route('absen.lokasi.verify', 'check_in'), ['latitude' => -6.2, 'longitude' => 106.8]);

        $this->actingAs($this->user)->post(route('absen.check-in'), [
            'latitude' => -6.2, 'longitude' => 106.8, 'photo' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertRedirect(route('home'))
            ->assertSessionMissing('absen_lokasi');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_out_is_allowed_without_check_in(): void
    {
        $this->actingAs($this->user)->get(route('absen.lokasi', 'check_out'))
            ->assertOk();
    }

    public function test_check_out_card_shows_after_check_in(): void
    {
        Attendance::create([
            'employee_id' => $this->employee->id, 'branch_id' => $this->kantor->id, 'work_date' => '2026-11-30',
            'check_in_at' => Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'), 'status' => Attendance::STATUS_ON_TIME,
            'approval_status' => Attendance::APPROVAL_AUTO,
        ]);

        $this->actingAs($this->user)->get(route('home'))
            ->assertSee(route('absen.lokasi', 'check_out'), false)
            ->assertDontSee(route('absen.lokasi', 'check_in'), false);
    }

    public function test_bebas_lokasi_can_verify_from_anywhere(): void
    {
        $this->employee->update(['bebas_lokasi' => true]);

        $this->actingAs($this->user)->post(route('absen.lokasi.verify', 'check_in'), ['latitude' => -7.0, 'longitude' => 110.0])
            ->assertRedirect(route('absen.foto', 'check_in'));
    }
}
