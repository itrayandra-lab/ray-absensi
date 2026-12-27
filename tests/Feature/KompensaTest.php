<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Services\KompensaAssertionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KompensaTest extends TestCase
{
    use RefreshDatabase;

    private string $keyPath;

    protected function setUp(): void
    {
        parent::setUp();

        // Fixture key dummy khusus test (bukan credential nyata). Sengaja tidak generate
        // via openssl_pkey_new: config OpenSSL lokal Windows/Herd tidak selalu tersedia.
        $this->keyPath = base_path('tests/Fixtures/kompensa-test-key.pem');

        config([
            'services.kompensa.base_url' => 'https://kompensa.test',
            'services.kompensa.api_key' => 'test-api-key',
            'services.kompensa.assertion_issuer' => 'https://humora.rayandra.com',
            'services.kompensa.assertion_audience' => 'kompensa-api',
            'services.kompensa.assertion_key_id' => 'humora-assertion-1',
            'services.kompensa.private_key_path' => $this->keyPath,
            'services.kompensa.private_key_passphrase' => null,
        ]);
    }

    private function employeeUser(): User
    {
        $user = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        Employee::create([
            'employee_code' => '1803', 'name' => $user->name, 'email' => $user->email,
            'status' => 'Active', 'user_id' => $user->id,
        ]);

        return $user;
    }

    private function fakeTokenExchange(): void
    {
        Http::fake([
            'kompensa.test/api/health' => Http::response([
                'status' => 'ok',
                'service' => 'kompensa-api',
                'version' => '0.1.0',
                'uptimeSeconds' => 3600,
                'timestamp' => '2026-12-24T06:00:00.000Z',
            ], 200),
            'kompensa.test/api/auth/employee-token/revoke' => Http::response(['revoked' => true], 200),
            'kompensa.test/api/auth/employee-token' => Http::response([
                'access_token' => 'token-123',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'scope' => 'payslips:read:self',
                'employeeRef' => '1803',
                'organizationRef' => 'ORG1',
            ], 200),
        ]);
    }

    public function test_assertion_is_rs256_with_required_claims(): void
    {
        $assertion = app(KompensaAssertionService::class)->createAssertion('1803');
        [$head, $payload] = array_map(
            fn ($part) => json_decode(base64_decode(strtr($part, '-_', '+/')), true),
            array_slice(explode('.', $assertion), 0, 2)
        );

        $this->assertSame('RS256', $head['alg']);
        $this->assertSame('humora-employee-assertion+jwt', $head['typ']);
        $this->assertSame('humora-assertion-1', $head['kid']);
        $this->assertSame('1803', $payload['employeeRef']);
        $this->assertSame('kompensa-api', $payload['aud']);
        $this->assertLessThanOrEqual(60, $payload['exp'] - $payload['iat']);
        $this->assertGreaterThanOrEqual(16, strlen($payload['jti']));
    }

    public function test_payslip_list_exchanges_token_then_calls_personal_api(): void
    {
        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/payslips*' => Http::response(['payslips' => [[
                'id' => 7, 'payslipNumber' => 'PS-2026-12', 'periodCode' => '2026-12', 'periodName' => 'Desember 2026',
                'netPay' => '5000000',
            ]]]),
        ]);

        // Halaman biasa hanya shell (lazy-load): tidak ada pemanggilan API sampai AJAX jalan.
        $this->actingAs($this->employeeUser())
            ->get(route('payslips.index'))
            ->assertOk()
            ->assertSee('id="payslips-list"', false)
            ->assertSee('id="period-btn"', false)
            // Default periode = bulan ini.
            ->assertSee(now()->format('Y-m'), false);
        Http::assertNothingSent();

        // Request AJAX dari halaman: exchange token lalu panggil endpoint personal, balas JSON.
        $this->getJson(route('payslips.index'))
            ->assertOk()
            ->assertJsonPath('payslips.0.periodName', 'Desember 2026')
            ->assertJsonPath('payslips.0.netPay', '5000000');

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/api/auth/employee-token')
            && $r->header('X-API-Key')[0] === 'test-api-key'
            && str_contains($r->data()['assertion'], '.'));
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/api/me/payslips')
            && $r->header('Authorization')[0] === 'Bearer token-123'
            && $r->header('X-API-Key')[0] === 'test-api-key');
    }

    public function test_scope_denied_is_shown_as_error(): void
    {
        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/payslips*' => Http::response([
                'error' => ['code' => 'INTEGRATION_SCOPE_DENIED', 'message' => 'Scope tidak diizinkan.'],
            ], 403),
        ]);

        $this->actingAs($this->employeeUser())
            ->getJson(route('payslips.index'))
            ->assertStatus(403)
            ->assertJsonPath('message', 'Fitur ini belum diaktifkan untuk akun Anda. Silakan hubungi HR/admin untuk bantuan.')
            ->assertJsonPath('apiMessage', 'Scope tidak diizinkan.')
            ->assertJsonPath('errorCode', 'INTEGRATION_SCOPE_DENIED');
    }

    public function test_unreachable_server_shows_friendly_message_without_curl_detail(): void
    {
        // Server Kompensa tidak terjangkau (mis. DNS gagal): ConnectionException cURL
        // harus dibungkus pesan ramah, bukan tampil mentah ke pengguna.
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('cURL error 6: Could not resolve host: kompensa.test for https://kompensa.test/api/me/payslips?period=2026-12');
        });

        $this->actingAs($this->employeeUser())
            ->getJson(route('payslips.index', ['period' => '2026-12']))
            ->assertStatus(502)
            ->assertJsonPath('errorCode', 'KOMPENSA_UNREACHABLE')
            ->assertJsonPath('message', 'Layanan penggajian sedang tidak bisa dihubungi. Silakan coba lagi sebentar lagi. Jika masih bermasalah, hubungi admin.');
    }

    public function test_loans_page_is_view_only_and_loads_via_ajax(): void
    {
        // Fitur create/cancel pengajuan pinjaman tidak ada: pinjaman hanya view.
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('loans.create'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('loans.store'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('loans.cancel'));

        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/loans' => Http::response(['loans' => [[
                'loanRef' => 'LN-1', 'loanName' => 'Renovasi', 'status' => 'PAID_OFF', 'amount' => '250000', 'installmentCount' => 1,
                'effectiveDate' => '2026-11-10', 'paidOffAt' => '2026-12-10T05:00:00.000Z',
            ]]]),
        ]);

        // Halaman biasa: shell saja, tanpa tombol pengajuan dan tanpa memanggil API.
        $this->actingAs($this->employeeUser())
            ->get(route('loans.index'))
            ->assertOk()
            ->assertSee('id="loans-list"', false)
            ->assertSee('statusLabel', false)
            ->assertDontSee('/pinjaman/buat', false);
        Http::assertNothingSent();

        // Request AJAX: balas JSON daftar pinjaman.
        $this->getJson(route('loans.index'))
            ->assertOk()
            ->assertJsonPath('loans.0.loanRef', 'LN-1')
            ->assertJsonPath('loans.0.status', 'PAID_OFF')
            ->assertJsonPath('loans.0.paidOffAt', '2026-12-10T05:00:00.000Z');
    }

    public function test_loan_detail_ajax_returns_balance_and_installments_as_is(): void
    {
        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/loans/LN-1' => Http::response(['loan' => [
                'loanRef' => 'LN-1', 'loanName' => 'PINJAMAN KARYAWAN', 'amount' => '250000.00',
                'installmentCount' => 1, 'interestRate' => '0.00', 'effectiveDate' => '2026-10-16',
                'status' => 'PAID_OFF', 'paidOffAt' => '2026-12-16T11:25:53.364Z',
                'schedule' => [['paymentDate' => '2026-10-25', 'principal' => '250000.00', 'interest' => '0.00']],
                'installments' => [['id' => 4806, 'sequence' => 1, 'paymentDate' => '2026-10-25', 'principal' => '250000.00', 'interest' => '0.00', 'status' => 'PAID', 'paidAmount' => '250000.00']],
                'balance' => ['totalDue' => '250000.00', 'paidDue' => '250000.00', 'remainingDue' => '0.00'],
            ]]),
        ]);

        $this->actingAs($this->employeeUser())
            ->getJson(route('loans.show', 'LN-1'))
            ->assertOk()
            ->assertJsonPath('loan.status', 'PAID_OFF')
            ->assertJsonPath('loan.balance.remainingDue', '0.00')
            ->assertJsonPath('loan.installments.0.status', 'PAID');
    }

    public function test_deductions_without_required_scope_explains_missing_scope_without_retry(): void
    {
        // Token dari fakeTokenExchange hanya punya scope payslips:read:self.
        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/recurring-deductions' => Http::response([
                'error' => ['code' => 'INVALID_EMPLOYEE_TOKEN', 'message' => 'Token karyawan tidak valid atau tidak memiliki scope yang diperlukan.'],
            ], 401),
        ]);

        $this->actingAs($this->employeeUser())
            ->getJson(route('deductions.index'))
            ->assertStatus(401)
            ->assertJsonPath('errorCode', 'INVALID_EMPLOYEE_TOKEN')
            ->assertJsonPath('message', 'Fitur ini belum bisa diakses untuk akun Anda. Silakan hubungi HR/admin untuk bantuan.')
            ->assertJsonPath('apiMessage', 'Token karyawan tidak valid atau tidak memiliki scope yang diperlukan.')
            ->assertJsonPath('detail', fn ($msg) => str_contains($msg, 'recurring-deductions:read:self')
                && str_contains($msg, 'payslips:read:self'));

        // Scope tidak ada di token: jangan exchange ulang percuma, endpoint hanya dipanggil sekali.
        $calls = Http::recorded()
            ->filter(fn ($pair) => str_contains($pair[0]->url(), '/api/me/recurring-deductions'))
            ->count();
        $this->assertSame(1, $calls);
    }

    public function test_signature_failure_logs_diagnostics_without_secrets(): void
    {
        Http::fake([
            'kompensa.test/api/auth/employee-token' => Http::response([
                'error' => ['code' => 'INVALID_ASSERTION_SIGNATURE', 'message' => 'Signature assertion tidak valid.'],
            ], 401),
        ]);
        \Illuminate\Support\Facades\Log::spy();

        $this->actingAs($this->employeeUser())
            ->getJson(route('payslips.index'))
            ->assertStatus(401)
            ->assertJsonPath('errorCode', 'INVALID_ASSERTION_SIGNATURE')
            ->assertJsonPath('message', 'Koneksi ke layanan penggajian belum berhasil disiapkan. Silakan coba lagi nanti atau hubungi admin.')
            ->assertJsonPath('apiMessage', 'Signature assertion tidak valid.')
            ->assertJsonPath('detail', fn ($msg) => str_contains($msg, 'public key di server Kompensa tidak cocok'));

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->withArgs(function ($message, $context) {
                return $message === 'Kompensa API error'
                    && ($context['error_code'] ?? null) === 'INVALID_ASSERTION_SIGNATURE'
                    && ($context['stage'] ?? null) === 'exchange'
                    && ($context['local_verify'] ?? false) === true
                    && ! empty($context['key_fingerprint'])
                    && ! empty($context['api_key_fingerprint'])
                    && ! array_key_exists('access_token', $context)
                    && ! array_key_exists('assertion', $context)
                    && ! in_array('test-api-key', $context, true);
            })
            ->once();
    }

    public function test_diagnose_command_reports_exchange_without_leaking_token(): void
    {
        $this->fakeTokenExchange();

        $this->artisan('kompensa:diagnose', ['employeeRef' => '1803'])
            ->assertExitCode(0)
            ->doesntExpectOutputToContain('token-123');
    }

    public function test_diagnose_command_can_print_public_key_for_operator(): void
    {
        $this->artisan('kompensa:diagnose', ['employeeRef' => '1803', '--public-key' => true])
            ->assertExitCode(0)
            ->expectsOutputToContain('BEGIN PUBLIC KEY')
            ->doesntExpectOutputToContain('PRIVATE KEY');
    }

    public function test_ajax_request_retries_with_fresh_token_when_session_token_revoked(): void
    {
        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/loans' => Http::sequence()
                ->push(['error' => ['code' => 'EMPLOYEE_TOKEN_REVOKED', 'message' => 'Token sudah dicabut.']], 401)
                ->push(['loans' => []], 200),
        ]);

        // Token lama masih ada di sesi, tapi sudah dicabut di sisi Kompensa.
        session(['kompensa_token' => [
            'access_token' => 'stale-token',
            'expires_at' => time() + 3600,
            'employeeRef' => '1803',
        ]]);

        $this->actingAs($this->employeeUser())
            ->getJson(route('loans.index'))
            ->assertOk()
            ->assertJsonPath('loans', []);

        // Percobaan pertama memakai token lama, ulangan memakai token hasil exchange baru.
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/api/me/loans')
            && $r->header('Authorization')[0] === 'Bearer stale-token');
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/api/me/loans')
            && $r->header('Authorization')[0] === 'Bearer token-123');
    }

    public function test_logout_revokes_kompensa_token(): void
    {
        $this->fakeTokenExchange();
        Http::fake([
            'kompensa.test/api/me/payslips*' => Http::response(['payslips' => []]),
        ]);

        $user = $this->employeeUser();
        // Muat data via AJAX dulu supaya token tersimpan di sesi, baru logout harus me-revoke.
        $this->actingAs($user)->getJson(route('payslips.index'))->assertOk();

        $this->actingAs($user)->post(route('logout'))->assertRedirect('/');

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), 'employee-token/revoke')
            && $r->data()['access_token'] === 'token-123');
    }
}
