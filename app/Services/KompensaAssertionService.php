<?php

namespace App\Services;

use RuntimeException;

/**
 * Pembuat RS256 assertion untuk Kompensa (POST /api/auth/employee-token).
 * Assertion dibuat baru setiap kali (iat/exp/jti segar), employeeRef selalu dari
 * data karyawan milik sesi yang sah — tidak pernah dari input browser.
 */
class KompensaAssertionService
{
    public function createAssertion(string $employeeRef): string
    {
        $config = config('services.kompensa');
        $keyPath = $config['private_key_path'] ?? null;
        if (! $keyPath || ! is_file($keyPath)) {
            throw new RuntimeException('Private key Kompensa belum dipasang di server.');
        }

        $pem = file_get_contents($keyPath);
        $key = $pem === false ? false : openssl_pkey_get_private($pem, $config['private_key_passphrase'] ?: null);
        if ($key === false) {
            throw new RuntimeException('Private key Kompensa tidak valid.');
        }

        $details = openssl_pkey_get_details($key);
        if ($details === false || $details['type'] !== OPENSSL_KEYTYPE_RSA || $details['bits'] < 2048) {
            throw new RuntimeException('Private key Kompensa harus RSA minimal 2048 bit.');
        }

        $now = time();
        $header = [
            'alg' => 'RS256',
            'typ' => 'humora-employee-assertion+jwt',
            'kid' => $config['assertion_key_id'],
        ];
        $payload = [
            'iss' => $config['assertion_issuer'],
            'aud' => $config['assertion_audience'],
            'employeeRef' => $employeeRef,
            'iat' => $now,
            'exp' => $now + 60,
            'jti' => bin2hex(random_bytes(24)),
        ];

        $input = $this->base64Url(json_encode($header, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES))
            .'.'.$this->base64Url(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

        if (! openssl_sign($input, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani assertion Kompensa.');
        }

        return $input.'.'.$this->base64Url($signature);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
