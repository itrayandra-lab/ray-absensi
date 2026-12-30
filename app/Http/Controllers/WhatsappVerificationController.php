<?php

namespace App\Http\Controllers;

use App\Services\WahaApiException;
use App\Services\WhatsappOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Kirim dan periksa OTP WhatsApp (dipakai popup verifikasi nomor di Home). */
class WhatsappVerificationController extends Controller
{
    public function send(Request $request, WhatsappOtpService $otp): JsonResponse
    {
        $data = $request->validate(['phone' => ['nullable', 'string', 'regex:/^[0-9]+$/', 'max:16']], [
            'phone.regex' => 'Nomor WhatsApp hanya boleh berisi angka.',
        ]);

        try {
            $result = $otp->sendOtp($request->user(), $data['phone'] ?? null);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'OTP tidak bisa dikirim.', 'errors' => $e->errors()], 422);
        } catch (WahaApiException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'message' => 'Kode OTP berhasil dikirim ke WhatsApp '.$result['phone'].'.',
            'phone' => $result['phone'],
            'expires_in' => $result['expires_in'],
        ]);
    }

    public function verify(Request $request, WhatsappOtpService $otp): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:4']]);

        try {
            $result = $otp->verifyOtp($request->user(), $data['code']);
        } catch (ValidationException $e) {
            return response()->json(['message' => 'Verifikasi gagal.', 'errors' => $e->errors()], 422);
        }

        return response()->json(['message' => 'Nomor WhatsApp berhasil diverifikasi.', 'phone' => $result['phone']]);
    }

    /** Tunda popup sampai besok (tetap dianggap belum terverifikasi bulan ini). */
    public function dismiss(Request $request): JsonResponse
    {
        $request->session()->put('wa-otp-dismissed', now()->toDateString());

        return response()->json(['message' => 'Baik, kami ingatkan lagi besok.']);
    }
}
