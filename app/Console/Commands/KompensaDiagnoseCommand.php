<?php

namespace App\Console\Commands;

use App\Services\KompensaAssertionService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Diagnosa integrasi Kompensa dari terminal (tidak mencetak secret/token/assertion penuh).
 *
 *   php artisan kompensa:diagnose {employeeRef}
 *   php artisan kompensa:diagnose {employeeRef} --public-key
 *
 * Memeriksa: konfigurasi, health/uptime server (untuk tahu apakah API sudah restart),
 * private key (fingerprint DER), assertion dibuat & terverifikasi lokal, lalu satu kali
 * exchange ke server Kompensa. Cocokkan fingerprint dengan yang terpasang di server.
 */
class KompensaDiagnoseCommand extends Command
{
    protected $signature = 'kompensa:diagnose
        {employeeRef : employeeRef uji (ID karyawan Humora) yang akan dites}
        {--public-key : Cetak public key PEM (aman dibagikan ke operator) lalu berhenti}';

    protected $description = 'Diagnosa koneksi Kompensa: config, health server, fingerprint key, verifikasi lokal assertion, dan 1x exchange';

    public function handle(KompensaAssertionService $assertions): int
    {
        $config = config('services.kompensa');
        $employeeRef = (string) $this->argument('employeeRef');

        $this->info('== Konfigurasi ==');
        $this->line('base_url       : '.($config['base_url'] ?? ''));
        $this->line('api_key        : '.(! empty($config['api_key']) ? 'ada (len '.strlen($config['api_key']).')' : 'KOSONG'));
        $this->line('issuer/audience: '.($config['assertion_issuer'] ?? '').' / '.($config['assertion_audience'] ?? ''));
        $this->line('kid            : '.($config['assertion_key_id'] ?? ''));
        $this->line('private_key    : '.($config['private_key_path'] ?? 'KOSONG'));

        $this->info("\n== Server Kompensa ==");
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        try {
            $health = Http::acceptJson()
                ->withOptions(['allow_redirects' => false])
                ->timeout(10)
                ->get($baseUrl.'/api/health');
            if ($health->successful()) {
                $data = $health->json() ?? [];
                $now = ! empty($data['timestamp']) ? Carbon::parse($data['timestamp']) : now();
                $this->line('service/version: '.($data['service'] ?? '-').' / '.($data['version'] ?? '-'));
                if (is_numeric($data['uptimeSeconds'] ?? null)) {
                    $started = $now->copy()->subSeconds((int) $data['uptimeSeconds']);
                    $this->line('uptime         : '.(int) $data['uptimeSeconds'].' s');
                    $this->line('started (UTC)  : '.$started->copy()->utc()->format('Y-m-d H:i:s'));
                    $this->line('started (WIB)  : '.$started->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'));
                    $this->line('-> Bila operator baru mengganti public key, pastikan proses API sudah restart (waktu started berubah).');
                }
            } else {
                $this->line('health check gagal: HTTP '.$health->status());
            }
        } catch (Throwable $e) {
            $this->line('health check gagal: '.$e->getMessage());
        }

        $this->info("\n== Private key ==");
        $keyPath = $config['private_key_path'] ?? null;
        if (! $keyPath || ! is_file($keyPath)) {
            $this->error('File private key tidak ditemukan.');

            return self::FAILURE;
        }
        $key = openssl_pkey_get_private(file_get_contents($keyPath), $config['private_key_passphrase'] ?: null);
        if ($key === false) {
            $this->error('Private key tidak bisa dibaca (format/passphrase salah).');

            return self::FAILURE;
        }
        $details = openssl_pkey_get_details($key);
        $pemBody = preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s/', '', $details['key'] ?? '');
        $this->line('tipe/bits      : RSA '.($details['bits'] ?? '?').' bit');
        $this->line('DER fingerprint: '.hash('sha256', base64_decode($pemBody)));
        $this->line('-> Samakan dengan fingerprint public key yang terpasang di server Kompensa.');

        if ($this->option('public-key')) {
            $this->info("\n== Public key (aman dibagikan ke operator) ==");
            $this->line($details['key'] ?? '');

            return self::SUCCESS;
        }

        $this->info("\n== Assertion (dibuat & diverifikasi lokal) ==");
        try {
            $jwt = $assertions->createAssertion($employeeRef);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        [$head, $payload, $signature] = explode('.', $jwt);
        $this->line('header : '.base64_decode(strtr($head, '-_', '+/')));
        $this->line('payload: '.base64_decode(strtr($payload, '-_', '+/')));
        $verified = openssl_verify("$head.$payload", base64_decode(strtr($signature, '-_', '+/')), $details['key'] ?? '', OPENSSL_ALGO_SHA256) === 1;
        $this->line('signature lokal valid: '.($verified ? 'YA' : 'TIDAK'));

        $this->info("\n== Exchange ke server Kompensa ==");
        if (empty($config['api_key'])) {
            $this->error('KOMPENSA_API_KEY kosong, exchange dilewati.');

            return self::FAILURE;
        }
        $response = Http::acceptJson()
            ->withOptions(['allow_redirects' => false])
            ->withHeaders(['X-API-Key' => $config['api_key']])
            ->timeout(10)
            ->post(rtrim($config['base_url'], '/').'/api/auth/employee-token', ['assertion' => $jwt]);

        $this->line('HTTP status  : '.$response->status());
        if ($response->successful()) {
            $data = $response->json() ?? [];
            $this->line('access_token : diterima (len '.strlen($data['access_token'] ?? '').', tidak ditampilkan)');
            $this->line('scope/org    : '.($data['scope'] ?? '').' / '.($data['organizationRef'] ?? ''));

            return self::SUCCESS;
        }

        $this->error('error        : '.($response->json('error.code') ?? '').' — '.($response->json('error.message') ?? ''));
        $this->line('Bila INVALID_ASSERTION_SIGNATURE: public key di server bukan pasangan private');
        $this->line('key ini. Minta operator memasang public key yang cocok (fingerprint di atas)');
        $this->line('lalu RESTART/redeploy proses API Kompensa (cek waktu started di atas berubah).');
        $this->line('Cetak public key untuk operator: php artisan kompensa:diagnose '.$employeeRef.' --public-key');

        return self::FAILURE;
    }
}
