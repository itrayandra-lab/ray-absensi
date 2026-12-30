<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\WhatsappVerification;
use App\Services\WhatsappOtpService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Verifikasi nomor WhatsApp karyawan via OTP WAHA, sebulan sekali dengan tanggal acak per pengguna. */
class WhatsappOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.waha.base_url' => 'https://wa.test',
            'services.waha.api_key' => 'test-waha-key',
            'services.waha.session' => 'raynotif',
        ]);
        foreach ([User::ROLE_HR, User::ROLE_SUPER_ADMIN, User::ROLE_EMPLOYEE] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function employeeUser(string $phone = '081329995238'): array
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $user->syncRoles([User::ROLE_EMPLOYEE]);
        $company = Company::create(['code' => 'AAA', 'nama' => 'PT A']);
        $branch = Branch::create(['name' => 'Kantor', 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meter' => 100]);
        $employee = Employee::create([
            'employee_code' => '12221436', 'name' => 'Taufan Ngawi', 'company_id' => $company->id,
            'branch_id' => $branch->id, 'status' => 'Active', 'user_id' => $user->id, 'phone' => $phone,
        ]);

        return [$user, $employee];
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['role' => $role]);
        $user->syncRoles([$role]);

        return $user;
    }

    /** Tanggal 28 bulan ini (siang, >= 12:00): selalu >= tanggal acak (1-28) siapa pun penggunanya. */
    private function dueDate(): string
    {
        return now()->format('Y-m').'-28 13:00:00';
    }

    public function test_home_shows_otp_popup_only_when_this_month_is_due(): void
    {
        [$user] = $this->employeeUser();

        $this->travelTo(Carbon::parse($this->dueDate()));
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Pastikan Nomor WhatsApp Anda Aktif')
            ->assertSee('081329995238')
            ->assertSee('window.location.reload()', false); // "Nanti saja" me-refresh halaman

        // Sudah terverifikasi setelah tanggal jatuh tempo bulan ini: popup tidak muncul lagi bulan ini
        WhatsappVerification::create([
            'user_id' => $user->id, 'employee_id' => $user->employee->id,
            'phone' => '081329995238', 'verified_at' => now(),
        ]);
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Pastikan Nomor WhatsApp Anda Aktif');
    }

    public function test_due_day_is_random_between_1_and_28_and_varies_per_user_and_month(): void
    {
        $days = [];
        for ($userId = 1; $userId <= 40; $userId++) {
            $days[] = WhatsappOtpService::dueDayFor($userId, Carbon::parse('2026-12-01'));
        }
        $this->assertTrue(min($days) >= 1 && max($days) <= 28);
        $this->assertGreaterThan(10, count(array_unique($days))); // benar-benar menyebar, bukan satu tanggal tetap
        $this->assertNotSame($days[0], WhatsappOtpService::dueDayFor(1, Carbon::parse('2027-01-01')));
    }

    /** @return string kode OTP yang terekam pada request WAHA terakhir */
    private function sentOtpCode(): string
    {
        $code = null;
        Http::assertSent(function ($request) use (&$code) {
            if (preg_match('/\*(\d{4})\*/', (string) $request['text'], $m)) {
                $code = $m[1];
            }

            return true;
        });

        return (string) $code;
    }

    public function test_send_otp_via_waha_then_verify_same_number_does_not_notify_hr_or_super_admin(): void
    {
        Http::fake(['wa.test/api/sendText' => Http::response(['status' => true], 200)]);
        [$user, $employee] = $this->employeeUser();
        $hr = $this->userWithRole(User::ROLE_HR);
        $superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);

        $this->actingAs($user)->postJson(route('whatsapp-otp.send'))
            ->assertOk()
            ->assertJsonPath('phone', '081329995238');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://wa.test/api/sendText'
                && ($request->header('X-Api-Key')[0] ?? null) === 'test-waha-key'
                && $request['chatId'] === '6281329995238@c.us'
                && $request['session'] === 'raynotif'
                && preg_match('/\*\d{4}\*/', (string) $request['text']);
        });

        $code = $this->sentOtpCode();
        $this->actingAs($user)->postJson(route('whatsapp-otp.verify'), ['code' => $code])
            ->assertOk()
            ->assertJsonPath('phone', '081329995238');

        $this->assertDatabaseHas('whatsapp_verifications', [
            'user_id' => $user->id, 'employee_id' => $employee->id, 'phone' => '081329995238',
        ]);

        // Nomor tidak berubah: tidak ada notifikasi ke HR / super_admin.
        $this->assertDatabaseMissing('notifications', ['notifiable_type' => User::class, 'notifiable_id' => $hr->id]);
        $this->assertDatabaseMissing('notifications', ['notifiable_type' => User::class, 'notifiable_id' => $superAdmin->id]);
    }

    public function test_changing_number_replaces_employee_phone_after_verification_and_notifies_hr_super_admin(): void
    {
        Http::fake(['wa.test/api/sendText' => Http::response(['status' => true], 200)]);
        [$user, $employee] = $this->employeeUser();
        $hr = $this->userWithRole(User::ROLE_HR);
        $superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
        $otherEmployee = $this->userWithRole(User::ROLE_EMPLOYEE);

        $this->actingAs($user)->postJson(route('whatsapp-otp.send'), ['phone' => '6281234567890'])
            ->assertOk()
            ->assertJsonPath('phone', '081234567890');

        Http::assertSent(fn ($request) => $request['chatId'] === '6281234567890@c.us');
        $this->assertSame('081329995238', $employee->fresh()->phone); // belum berubah sebelum verifikasi

        $this->actingAs($user)->postJson(route('whatsapp-otp.verify'), ['code' => $this->sentOtpCode()])
            ->assertOk();

        $this->assertSame('081234567890', $employee->fresh()->phone);

        // Nomor berubah: notifikasi hanya untuk HR & super_admin.
        foreach ([$hr, $superAdmin] as $recipient) {
            $this->assertDatabaseHas('notifications', ['notifiable_type' => User::class, 'notifiable_id' => $recipient->id]);
        }
        $this->assertDatabaseMissing('notifications', ['notifiable_type' => User::class, 'notifiable_id' => $user->id]);
        $this->assertDatabaseMissing('notifications', ['notifiable_type' => User::class, 'notifiable_id' => $otherEmployee->id]);
        $this->assertStringContainsString('Nomor diganti dari 081329995238', $hr->fresh()->notifications()->first()->data['body']);
    }

    public function test_wrong_code_and_expired_code_do_not_change_anything(): void
    {
        Http::fake(['wa.test/api/sendText' => Http::response(['status' => true], 200)]);
        [$user, $employee] = $this->employeeUser();

        $this->actingAs($user)->postJson(route('whatsapp-otp.send'))->assertOk();
        $code = $this->sentOtpCode();
        $wrong = $code === '0000' ? '0001' : '0000';

        $this->actingAs($user)->postJson(route('whatsapp-otp.verify'), ['code' => $wrong])
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'Kode OTP salah. Periksa kembali 4 angka yang Anda terima.');
        $this->assertSame('081329995238', $employee->fresh()->phone);
        $this->assertSame(0, WhatsappVerification::count());

        // Kedaluwarsa: cache OTP hilang
        Cache::forget('wa-otp:'.$user->id);
        $this->actingAs($user)->postJson(route('whatsapp-otp.verify'), ['code' => $code])
            ->assertUnprocessable();
        $this->assertSame(0, WhatsappVerification::count());
    }

    public function test_invalid_phone_is_rejected_before_waha_is_called(): void
    {
        Http::fake();
        [$user] = $this->employeeUser();

        $this->actingAs($user)->postJson(route('whatsapp-otp.send'), ['phone' => '123'])
            ->assertUnprocessable();

        // Hanya angka yang boleh: strip/tanda baca/huruf ditolak server
        $this->actingAs($user)->postJson(route('whatsapp-otp.send'), ['phone' => '0812-3456-abc'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Nomor WhatsApp hanya boleh berisi angka.');

        Http::assertNothingSent();
    }

    public function test_waha_failure_returns_error_and_clears_pending_code(): void
    {
        Http::fake(['wa.test/api/sendText' => Http::response(['message' => 'session not found'], 500)]);
        [$user, $employee] = $this->employeeUser();

        $this->actingAs($user)->postJson(route('whatsapp-otp.send'))
            ->assertStatus(502);

        $this->actingAs($user)->postJson(route('whatsapp-otp.verify'), ['code' => '1234'])
            ->assertUnprocessable();
        $this->assertSame('081329995238', $employee->fresh()->phone);
    }

    public function test_dismiss_snoozes_popup_until_tomorrow(): void
    {
        [$user] = $this->employeeUser();
        $this->travelTo(Carbon::parse($this->dueDate()));

        $this->actingAs($user)->postJson(route('whatsapp-otp.dismiss'))->assertOk();
        $this->actingAs($user)->get(route('home'))->assertDontSee('Pastikan Nomor WhatsApp Anda Aktif');

        $this->travelTo(Carbon::parse($this->dueDate())->addDay());
        $this->actingAs($user)->get(route('home'))->assertSee('Pastikan Nomor WhatsApp Anda Aktif');
    }

    public function test_popup_does_not_show_in_the_morning_only_after_noon(): void
    {
        config(['app.env' => 'production']);
        [$user] = $this->employeeUser();

        $this->travelTo(Carbon::parse(now()->format('Y-m').'-28 09:00:00'));
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertDontSee('Pastikan Nomor WhatsApp Anda Aktif');

        $this->travelTo(Carbon::parse(now()->format('Y-m').'-28 12:00:00'));
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Pastikan Nomor WhatsApp Anda Aktif');
    }

    public function test_in_local_environment_popup_can_show_even_in_the_morning(): void
    {
        config(['app.env' => 'local']);
        [$user] = $this->employeeUser();

        $this->travelTo(Carbon::parse(now()->format('Y-m').'-28 09:00:00'));
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee('Pastikan Nomor WhatsApp Anda Aktif');
    }

    public function test_refresh_after_otp_sent_restores_otp_step(): void
    {
        Http::fake(['wa.test/api/sendText' => Http::response(['status' => true], 200)]);
        [$user] = $this->employeeUser();
        $this->travelTo(Carbon::parse($this->dueDate()));

        // Sebelum kirim: popup mulai di langkah info
        $this->actingAs($user)->get(route('home'))->assertSee("step: 'info'", false);

        $this->actingAs($user)->postJson(route('whatsapp-otp.send'))->assertOk();

        // Setelah ter-refresh: langsung dibuka di langkah input OTP (tanpa kena cooldown kirim ulang)
        $this->actingAs($user)->get(route('home'))
            ->assertOk()
            ->assertSee("step: 'otp'", false);

        // Kode dari pengiriman sebelum refresh masih bisa dipakai
        $this->actingAs($user)->postJson(route('whatsapp-otp.verify'), ['code' => $this->sentOtpCode()])
            ->assertOk();
    }

    public function test_in_local_environment_dismissed_popup_can_appear_again_right_away(): void
    {
        [$user] = $this->employeeUser();
        $this->travelTo(Carbon::parse($this->dueDate()));

        $this->actingAs($user)->postJson(route('whatsapp-otp.dismiss'))->assertOk();

        // Masih local: tidak perlu menunggu besok, refresh langsung memunculkan lagi
        config(['app.env' => 'local']);
        $this->actingAs($user)->get(route('home'))->assertSee('Pastikan Nomor WhatsApp Anda Aktif');
    }
}
