<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu-satunya pemanggil endpoint POST /api/users SSO Raycorp (CREATE USER saja —
 * tidak ada read/update/delete user lewat API ini).
 *
 * Kredensial hanya hidup di server (.env: SSO_BASE_URL / SSO_API_CLIENT_ID /
 * SSO_API_CLIENT_SECRET, fallback ke SSO_CLIENT_ID / SSO_CLIENT_SECRET) dan tidak
 * pernah dikirim ke browser. Password user diteruskan sekali ke SSO saat create;
 * service ini sendiri tidak menyimpan apa pun (pemanggil boleh juga memperbarui
 * password lokal akunnya).
 */
class SsoUserService
{
    private const MAX_RETRIES = 2;

    private const BACKOFF_MS = [500, 1500];

    public function configured(): bool
    {
        $config = config('services.ssoraycorp');

        return ! empty($config['api_base_url'])
            && ! empty($config['api_client_id'])
            && ! empty($config['api_client_secret']);
    }

    /**
     * Buat user di SSO Raycorp.
     *
     * @param  array{name: string, employee_id: string, email: string, password: string, username?: ?string}  $input
     * @return array{outcome: 'created'|'already_exists', data: array<string, mixed>, errors: array<string, array<int, string>>}
     *
     * @throws SsoUserApiException 401 (kredensial salah/kosong), 422 non-duplikat, 5xx/jaringan setelah retry habis
     */
    public function createUser(array $input): array
    {
        if (! $this->configured()) {
            Log::error('SSO Raycorp belum dikonfigurasi (SSO_BASE_URL / SSO_API_CLIENT_ID / SSO_API_CLIENT_SECRET kosong).');

            throw new SsoUserApiException('Integrasi SSO Raycorp belum dikonfigurasi di server. Hubungi admin sistem.', 503);
        }

        $config = config('services.ssoraycorp');
        $payload = [
            'name' => trim($input['name']),
            'employee_id' => trim($input['employee_id']),
            'email' => trim($input['email']),
            'password' => $input['password'],
        ];
        // Username opsional: bila kosong server mengisi otomatis = employee_id. Field lain
        // (is_admin/status/roles/...) tidak pernah dikirim — selalu diabaikan server.
        if (! empty(trim($input['username'] ?? ''))) {
            $payload['username'] = trim($input['username']);
        }

        $url = rtrim($config['api_base_url'], '/').'/api/users';
        $attempt = 0;

        while (true) {
            try {
                $response = Http::acceptJson()
                    ->withHeaders([
                        'X-Client-Id' => $config['api_client_id'],
                        'X-Client-Secret' => $config['api_client_secret'],
                    ])
                    ->timeout(10)
                    ->post($url, $payload);
            } catch (ConnectionException $e) {
                if ($attempt < self::MAX_RETRIES) {
                    $this->backoff($attempt++);
                    continue;
                }

                Log::error('SSO Raycorp POST /api/users gagal jaringan setelah retry', $this->logContext($input, null, $e->getMessage()));

                throw new SsoUserApiException('Tidak bisa menghubungi SSO Raycorp. Coba lagi sebentar lagi.', 503);
            } catch (Throwable $e) {
                Log::error('SSO Raycorp POST /api/users error tak terduga', $this->logContext($input, null, $e->getMessage()));

                throw new SsoUserApiException('Tidak bisa menghubungi SSO Raycorp. Coba lagi sebentar lagi.', 503);
            }

            $status = $response->status();

            if ($status === 201) {
                $data = $response->json('data') ?? [];
                Log::info('SSO Raycorp user berhasil dibuat', $this->logContext($input, $status) + [
                    'sso_user_id' => $data['id'] ?? null,
                    'sso_uuid' => $data['uuid'] ?? null,
                    'username' => $data['username'] ?? null,
                ]);

                return ['outcome' => 'created', 'data' => $data, 'errors' => []];
            }

            if ($status === 422) {
                $errors = $response->json('errors') ?? [];
                // Duplikat email/employee_id/username: user sudah terdaftar di SSO —
                // jangan buat baru, jangan timpa password lama.
                if (array_intersect(['email', 'employee_id', 'username'], array_keys($errors))) {
                    Log::warning('SSO Raycorp user sudah terdaftar (422 duplikat)', $this->logContext($input, $status) + ['errors' => $errors]);

                    return ['outcome' => 'already_exists', 'data' => [], 'errors' => $errors];
                }

                throw new SsoUserApiException('Data user tidak valid menurut SSO Raycorp.', 422, $errors);
            }

            if ($status === 401) {
                // Kredensial salah/kosong: log sebagai error integrasi, jangan retry buta.
                Log::error('SSO Raycorp POST /api/users 401 (client_id/secret salah atau kosong)', $this->logContext($input, $status));

                throw new SsoUserApiException('Kredensial aplikasi ke SSO Raycorp ditolak (401). Hubungi admin SSO untuk memeriksa client_id/client_secret.', 401);
            }

            if ($status >= 500 && $attempt < self::MAX_RETRIES) {
                $this->backoff($attempt++);
                continue;
            }

            Log::error('SSO Raycorp POST /api/users gagal', $this->logContext($input, $status) + ['body' => $response->body()]);

            throw new SsoUserApiException(
                $status >= 500
                    ? 'SSO Raycorp sedang bermasalah (5xx). Hubungi admin SSO bila berlanjut.'
                    : "SSO Raycorp menolak request dengan status {$status}. Hubungi admin SSO.",
                $status,
            );
        }
    }

    private function backoff(int $attempt): void
    {
        usleep((self::BACKOFF_MS[$attempt] ?? 500) * 1000);
    }

    /** Konteks log aman: tidak pernah memuat password, client secret, atau token. */
    private function logContext(array $input, ?int $status, ?string $error = null): array
    {
        return [
            'employee_id' => $input['employee_id'] ?? null,
            'email_domain' => isset($input['email']) ? substr(strstr($input['email'], '@') ?: '', 1) : null,
            'host' => parse_url(config('services.ssoraycorp.api_base_url') ?? '', PHP_URL_HOST),
            'http_status' => $status,
            'error' => $error,
        ];
    }
}
