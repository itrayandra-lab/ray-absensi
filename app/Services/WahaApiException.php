<?php

namespace App\Services;

use RuntimeException;

/** Gagal menghubungi / ditolak gateway WAHA saat mengirim pesan WhatsApp. */
class WahaApiException extends RuntimeException
{
}
