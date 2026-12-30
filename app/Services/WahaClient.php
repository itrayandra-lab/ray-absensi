<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client WAHA (gateway WhatsApp): hanya mengirim teks ke POST /api/sendText.
 * Kredensial hanya hidup di server (.env: WAHA_BASE_URL / WAHA_API_KEY / WAHA_SESSION).
 */
class WahaClient
{
    public function configured(): bool
    {
        $config = config('services.waha');

        return ! empty($config['base_url']) && ! empty($config['api_key']) && ! empty($config['session']);
    }

    /**
     * @param  string  $internationalPhone  nomor internasional tanpa '+' (mis. 6281329995238)
     *
     * @throws WahaApiException
     */
    public function sendText(string $internationalPhone, string $text): void
    {
        if (! $this->configured()) {
            Log::error('WAHA belum dikonfigurasi (WAHA_BASE_URL / WAHA_API_KEY / WAHA_SESSION kosong).');

            throw new WahaApiException('Layanan WhatsApp belum dikonfigurasi di server. Hubungi admin sistem.');
        }

        $config = config('services.waha');

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-Api-Key' => $config['api_key'],
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post(rtrim($config['base_url'], '/').'/api/sendText', [
                    'chatId' => $internationalPhone.'@c.us',
                    'text' => $text,
                    'session' => $config['session'],
                ]);
        } catch (ConnectionException $e) {
            Log::error('WAHA tidak terjangkau', ['error' => $e->getMessage()]);

            throw new WahaApiException('Tidak bisa menghubungi layanan WhatsApp. Coba lagi sebentar lagi.');
        } catch (Throwable $e) {
            Log::error('WAHA error tak terduga', ['error' => $e->getMessage()]);

            throw new WahaApiException('Tidak bisa menghubungi layanan WhatsApp. Coba lagi sebentar lagi.');
        }

        if ($response->failed()) {
            Log::error('WAHA menolak /api/sendText', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new WahaApiException('Pengiriman WhatsApp gagal. Periksa nomor tujuan atau hubungi admin sistem.');
        }
    }
}
