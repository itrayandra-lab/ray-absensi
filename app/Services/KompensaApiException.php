<?php

namespace App\Services;

use RuntimeException;

/**
 * Error API Kompensa. Tiga lapis pesan:
 * - message: pesan ramah untuk pengguna (bahasa sederhana, tanpa istilah teknis)
 * - apiMessage: pesan asli persis dari respons API Kompensa
 * - detail: penjelasan teknis/internal (untuk log & diagnosa, ditampilkan collapsible)
 * Ditambah errorCode mesin dari API.
 */
class KompensaApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $errorCode = null,
        public readonly int $status = 0,
        public readonly ?string $apiMessage = null,
        public readonly ?string $detail = null,
    ) {
        parent::__construct($message);
    }
}
