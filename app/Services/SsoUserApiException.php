<?php

namespace App\Services;

use RuntimeException;

/**
 * Error saat membuat user di SSO Raycorp lewat POST /api/users.
 * `errors` berisi pesan per-field dari SSO untuk status 422.
 */
class SsoUserApiException extends RuntimeException
{
    /** @param array<string, array<int, string>> $errors */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly array $errors = [],
    ) {
        parent::__construct($message);
    }
}
