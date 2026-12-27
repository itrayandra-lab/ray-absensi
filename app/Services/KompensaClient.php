<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client API personal Kompensa (slip gaji, pinjaman, potongan rutin).
 *
 * Alur: assertion RS256 (employeeRef dari employee_code karyawan yang login)
 * ditukar menjadi employee access token, disimpan hanya di sesi backend.
 * Setiap request personal wajib X-API-Key yang sama + Authorization: Bearer.
 * Token tidak pernah dikirim ke browser.
 */
class KompensaClient
{
    private const SESSION_KEY = 'kompensa_token';

    private ?string $keyFingerprint = null;

    public function __construct(private readonly KompensaAssertionService $assertions) {}

    public function configured(): bool
    {
        $config = config('services.kompensa');

        return ! empty($config['base_url']) && ! empty($config['api_key']) && ! empty($config['private_key_path']);
    }

    /** @return array<string, mixed> */
    public function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, query: $query);
    }

    /** @return array<string, mixed> */
    public function post(string $path, array $body = []): array
    {
        return $this->request('POST', $path, body: $body);
    }

    /** Ambil PDF slip gaji (raw). Semua header wajib, sama seperti request JSON. */
    public function pdf(string $path): Response
    {
        $token = $this->accessToken();
        $response = $this->send('GET', $path, null, [], $token);

        if ($response->status() === 401 && $this->isTokenError($response)) {
            $token = (string) ($this->exchange(force: true)['access_token'] ?? '');
            $response = $this->send('GET', $path, null, [], $token);
        }

        if ($response->failed()) {
            throw $this->exceptionFrom($response, ['stage' => 'pdf', 'path' => $path]);
        }

        return $response;
    }

    /** Cabut token sesi ini (dipanggil saat logout). Kegagalan hanya dicatat, tidak menggagalkan logout. */
    public function revokeSessionToken(): void
    {
        try {
            $token = session(self::SESSION_KEY)['access_token'] ?? null;
            if (! $token || ! $this->configured()) {
                return;
            }

            $response = $this->send('POST', '/api/auth/employee-token/revoke', ['access_token' => $token], [], null, apiKeyOnly: true);
            if ($response->failed()) {
                Log::warning('Kompensa revoke token gagal', $this->logContext('revoke', '/api/auth/employee-token/revoke', $response));
            }
        } catch (Throwable $e) {
            Log::warning('Kompensa revoke token gagal', ['error' => $e->getMessage()]);
        } finally {
            session()->forget(self::SESSION_KEY);
        }
    }

    /** @return array<string, mixed> */
    private function request(string $method, string $path, ?array $body = null, array $query = []): array
    {
        $token = $this->accessToken();
        $response = $this->send($method, $path, $body, $query, $token);

        // Token kedaluwarsa/dicabut di tengah sesi: tukar sekali, lalu ulangi request.
        // Tapi bila token tidak punya scope endpoint ini, exchange ulang percuma — langsung gagalkan dengan petunjuk scope.
        if ($response->status() === 401 && $this->isTokenError($response) && $this->sessionHasScope($this->requiredScope($path))) {
            $token = (string) ($this->exchange(force: true)['access_token'] ?? '');
            $response = $this->send($method, $path, $body, $query, $token);
        }

        if ($response->failed()) {
            throw $this->exceptionFrom($response, ['stage' => 'request', 'method' => $method, 'path' => $path]);
        }

        return $response->json() ?? [];
    }

    private function send(string $method, string $path, ?array $body, array $query, ?string $token, bool $apiKeyOnly = false): Response
    {
        $this->ensureConfigured();

        $request = Http::acceptJson()
            ->withOptions(['allow_redirects' => false])
            ->withHeaders(['X-API-Key' => config('services.kompensa.api_key')])
            ->timeout(10);

        if (! $apiKeyOnly && $token) {
            $request = $request->withToken($token);
        }

        $url = rtrim(config('services.kompensa.base_url'), '/').$path;

        try {
            return $method === 'POST'
                ? $request->post($url, $body ?? [])
                : $request->get($url, $query);
        } catch (ConnectionException $e) {
            // Server Kompensa tidak terjangkau (DNS/gagal koneksi/timeout): pesan teknis cURL
            // tidak boleh tampil ke pengguna — bungkus sebagai error ramah, raw error hanya untuk diagnosa.
            Log::warning('Kompensa tidak bisa dihubungi', $this->logContext('connection', $path, null, ['error' => $e->getMessage()]));
            throw new KompensaApiException(
                'Layanan penggajian sedang tidak bisa dihubungi. Silakan coba lagi sebentar lagi. Jika masih bermasalah, hubungi admin.',
                'KOMPENSA_UNREACHABLE',
                502,
                detail: $e->getMessage(),
            );
        }
    }

    private function accessToken(): string
    {
        $stored = session(self::SESSION_KEY);
        if (is_array($stored) && ! empty($stored['access_token']) && ($stored['expires_at'] ?? 0) > time() + 60) {
            return $stored['access_token'];
        }

        return $this->exchange()['access_token'];
    }

    /** @return array<string, mixed> */
    private function exchange(bool $force = false): array
    {
        $this->ensureConfigured();

        $employee = auth()->user()?->employee;
        if (! $employee || $employee->employee_code === '') {
            session()->forget(self::SESSION_KEY);
            throw new KompensaApiException('Akun Anda belum terhubung ke data karyawan Humora.', 'EMPLOYEE_NOT_LINKED');
        }

        try {
            $assertion = $this->assertions->createAssertion((string) $employee->employee_code);
        } catch (Throwable $e) {
            Log::error('Kompensa buat assertion gagal', $this->logContext('create_assertion', '/api/auth/employee-token', null, ['error' => $e->getMessage()]));
            throw new KompensaApiException('Konfigurasi integrasi Kompensa di server belum siap. Hubungi admin.', 'ASSERTION_NOT_CONFIGURED', 503);
        }

        $diagnostics = $this->assertionDiagnostics($assertion, (string) $employee->employee_code);
        Log::info('Kompensa exchange dicoba', $diagnostics);

        $response = $this->send('POST', '/api/auth/employee-token', ['assertion' => $assertion], [], null, apiKeyOnly: true);
        if ($response->failed()) {
            session()->forget(self::SESSION_KEY);
            throw $this->exceptionFrom($response, ['stage' => 'exchange', 'path' => '/api/auth/employee-token'] + $diagnostics);
        }

        $data = $response->json() ?? [];
        session([self::SESSION_KEY => [
            'access_token' => $data['access_token'] ?? '',
            'expires_at' => time() + (int) ($data['expires_in'] ?? 3600),
            'employeeRef' => $data['employeeRef'] ?? (string) $employee->employee_code,
            'organizationRef' => $data['organizationRef'] ?? null,
            'scope' => $data['scope'] ?? '',
        ]]);

        Log::info('Kompensa exchange berhasil', $diagnostics + [
            'organizationRef' => $data['organizationRef'] ?? null,
            'scope' => $data['scope'] ?? '',
            // access_token sengaja tidak dicatat
        ]);

        return $data;
    }

    /** Scope personal yang diwajibkan endpoint Kompensa tertentu (null = tidak diketahui). */
    private function requiredScope(?string $path): ?string
    {
        return match (true) {
            $path !== null && str_contains($path, '/api/me/recurring-deductions') => 'recurring-deductions:read:self',
            $path !== null && str_contains($path, '/api/me/payslips') => 'payslips:read:self',
            $path !== null && str_contains($path, '/api/me/loans') => 'loans:read:self',
            default => null,
        };
    }

    private function sessionHasScope(?string $required): bool
    {
        if ($required === null) {
            return true;
        }
        $scope = trim((string) (session(self::SESSION_KEY)['scope'] ?? ''));
        if ($scope === '') {
            return true; // scope belum diketahui (token lama) — retry tetap diizinkan
        }

        return in_array($required, explode(' ', $scope), true);
    }

    private function isTokenError(Response $response): bool
    {
        return in_array($response->json('error.code'), [
            'EMPLOYEE_TOKEN_REVOKED',
            'INVALID_EMPLOYEE_TOKEN',
            'EMPLOYEE_TOKEN_REQUIRED',
        ], true);
    }

    private function exceptionFrom(Response $response, array $context = []): KompensaApiException
    {
        $code = $response->json('error.code') ? (string) $response->json('error.code') : null;
        // Pesan asli dari API Kompensa (apa adanya, untuk ditampilkan sebagai detail bila perlu).
        $apiMessage = (string) ($response->json('error.message') ?: 'Layanan Kompensa bermasalah. Coba lagi nanti.');
        $detail = $apiMessage;

        Log::warning('Kompensa API error', $this->logContext(
            $context['stage'] ?? 'request',
            $context['path'] ?? null,
            $response,
            array_diff_key($context, ['stage' => '', 'path' => ''])
        ));

        if ($code === 'INVALID_ASSERTION_SIGNATURE') {
            $detail .= ' (Kemungkinan public key di server Kompensa tidak cocok dengan private key Humora — bandingkan key_fingerprint di log ini; bila operator baru menggantinya, minta restart API.)';
        }

        $missingScope = null;
        if ($code === 'INVALID_EMPLOYEE_TOKEN') {
            $required = $this->requiredScope($context['path'] ?? null);
            $current = trim((string) (session(self::SESSION_KEY)['scope'] ?? ''));
            if ($required && ! $this->sessionHasScope($required)) {
                $missingScope = $required;
                $detail .= " (Scope `{$required}` belum ada di API key ini — scope token saat ini: ".($current !== '' ? $current : '(kosong)').'. Minta operator menambahkan scope tersebut ke API key.)';
            }
        }

        // Pesan utama untuk pengguna: ramah & tanpa istilah teknis. Detail teknis ada di $detail.
        return new KompensaApiException(
            $this->friendlyMessage($code, $missingScope),
            $code,
            $response->status(),
            apiMessage: $apiMessage,
            detail: $detail,
        );
    }

    /** Pesan error versi pengguna akhir — bahasa sederhana, tidak teknis. */
    private function friendlyMessage(?string $code, ?string $missingScope = null): string
    {
        return match ($code) {
            'INVALID_ASSERTION_SIGNATURE', 'ASSERTION_AUTH_NOT_CONFIGURED', 'INVALID_INTEGRATION_CREDENTIAL'
                => 'Koneksi ke layanan penggajian belum berhasil disiapkan. Silakan coba lagi nanti atau hubungi admin.',
            'INVALID_EMPLOYEE_TOKEN' => $missingScope
                ? 'Fitur ini belum bisa diakses untuk akun Anda. Silakan hubungi HR/admin untuk bantuan.'
                : 'Sesi Anda sudah berakhir. Silakan muat ulang halaman ini untuk masuk kembali.',
            'INTEGRATION_SCOPE_DENIED', 'INTEGRATION_ORGANIZATION_DENIED'
                => 'Fitur ini belum diaktifkan untuk akun Anda. Silakan hubungi HR/admin untuk bantuan.',
            'EMPLOYEE_TOKEN_REVOKED', 'EMPLOYEE_TOKEN_REQUIRED'
                => 'Sesi Anda sudah berakhir. Silakan muat ulang halaman ini untuk masuk kembali.',
            'EMPLOYEE_IDENTITY_NOT_MAPPED'
                => 'Akun Anda belum terhubung ke data penggajian. Silakan hubungi HR/admin untuk bantuan.',
            'PAYSLIP_NOT_FOUND'
                => 'Data yang Anda cari tidak ditemukan.',
            'RATE_LIMITED'
                => 'Terlalu banyak permintaan. Silakan tunggu sebentar lalu coba lagi.',
            default => 'Maaf, data tidak bisa dimuat saat ini. Silakan coba lagi sebentar lagi. Jika masih bermasalah, hubungi admin.',
        };
    }

    /**
     * Konteks log yang aman: identitas & fingerprint saja.
     * TIDAK PERNAH memuat API key, private key, assertion, atau access_token utuh —
     * fingerprint adalah hash satu arah untuk mencocokkan dengan server Kompensa.
     */
    private function logContext(string $stage, ?string $path, ?Response $response, array $extra = []): array
    {
        $config = config('services.kompensa');
        $stored = session(self::SESSION_KEY);

        return array_merge([
            'stage' => $stage,
            'path' => $path,
            'base_url_host' => parse_url($config['base_url'] ?? '', PHP_URL_HOST),
            'kid' => $config['assertion_key_id'] ?? null,
            'issuer' => $config['assertion_issuer'] ?? null,
            'audience' => $config['assertion_audience'] ?? null,
            'employeeRef' => $stored['employeeRef'] ?? auth()->user()?->employee?->employee_code,
            'key_fingerprint' => $this->keyFingerprint(),
            'api_key_fingerprint' => ! empty($config['api_key']) ? hash('sha256', $config['api_key']) : null,
            'has_access_token' => is_array($stored) && ! empty($stored['access_token']),
            'http_status' => $response?->status(),
            'error_code' => $response?->json('error.code'),
            'error_message' => $response?->json('error.message'),
        ], $extra);
    }

    /** Diagnosa assertion tanpa membocorkan isinya: header/payload ter-decode, verifikasi lokal, fingerprint key. */
    private function assertionDiagnostics(string $jwt, string $employeeRef): array
    {
        $parts = explode('.', $jwt);
        $decode = fn (?string $part) => $part ? json_decode(base64_decode(strtr($part, '-_', '+/')), true) : null;
        $header = $decode($parts[0] ?? null);
        $payload = $decode($parts[1] ?? null);

        $publicPem = null;
        $locallyValid = false;
        $path = config('services.kompensa.private_key_path');
        if (is_string($path) && is_file($path)) {
            $key = openssl_pkey_get_private(file_get_contents($path), config('services.kompensa.private_key_passphrase') ?: null);
            if ($key !== false) {
                $publicPem = openssl_pkey_get_details($key)['key'] ?? null;
                $signature = base64_decode(strtr($parts[2] ?? '', '-_', '+/'));
                $locallyValid = openssl_verify(($parts[0] ?? '').'.'.($parts[1] ?? ''), $signature, $publicPem, OPENSSL_ALGO_SHA256) === 1;
            }
        }

        return [
            'stage' => 'exchange',
            'path' => '/api/auth/employee-token',
            'employeeRef' => $employeeRef,
            'kid' => $header['kid'] ?? null,
            'alg' => $header['alg'] ?? null,
            'typ' => $header['typ'] ?? null,
            'iss' => $payload['iss'] ?? null,
            'aud' => $payload['aud'] ?? null,
            'iat' => $payload['iat'] ?? null,
            'exp' => $payload['exp'] ?? null,
            'jti_prefix' => isset($payload['jti']) ? substr((string) $payload['jti'], 0, 8) : null,
            'signature_len' => isset($parts[2]) ? strlen($parts[2]) : 0,
            'local_verify' => $locallyValid,
            'key_fingerprint' => $this->keyFingerprint(),
            'api_key_fingerprint' => ! empty(config('services.kompensa.api_key')) ? hash('sha256', config('services.kompensa.api_key')) : null,
            'base_url_host' => parse_url(config('services.kompensa.base_url') ?? '', PHP_URL_HOST),
        ];
    }

    /** SHA-256 dari public key DER yang diturunkan dari private key — aman dibagikan untuk dicocokkan ke operator. */
    private function keyFingerprint(): ?string
    {
        if ($this->keyFingerprint !== null) {
            return $this->keyFingerprint !== '' ? $this->keyFingerprint : null;
        }
        $this->keyFingerprint = '';

        $path = config('services.kompensa.private_key_path');
        if (! is_string($path) || ! is_file($path)) {
            return null;
        }
        $key = openssl_pkey_get_private(file_get_contents($path), config('services.kompensa.private_key_passphrase') ?: null);
        if ($key === false) {
            return null;
        }
        $publicPem = openssl_pkey_get_details($key)['key'] ?? null;
        if (! $publicPem) {
            return null;
        }
        $der = base64_decode(preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s/', '', $publicPem));

        return $this->keyFingerprint = hash('sha256', $der);
    }

    private function ensureConfigured(): void
    {
        if (! $this->configured()) {
            throw new KompensaApiException('Layanan penggajian belum bisa dihubungi dari server. Silakan coba lagi nanti atau hubungi admin.', 'KOMPENSA_NOT_CONFIGURED', 503);
        }
    }
}
