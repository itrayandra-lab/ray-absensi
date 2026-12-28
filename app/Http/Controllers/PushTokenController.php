<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Simpan token FCM browser ke kolom users.fcm_token (devkandil/notifire, satu token per user).
 * Endpoint sesi web aplikasi sendiri (bukan endpoint Sanctum bawaan paket), supaya browser
 * yang login lewat sesi biasa tetap bisa mendaftarkan perangkatnya.
 */
class PushTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fcm_token' => ['nullable', 'string', 'max:1024'],
            'token' => ['nullable', 'string', 'max:1024'],
        ]);

        $token = $data['fcm_token'] ?? $data['token'] ?? null;
        if (! $token) {
            throw ValidationException::withMessages(['fcm_token' => 'Token FCM wajib diisi.']);
        }

        $request->user()->updateFcmToken($token);

        return response()->json(['success' => true, 'message' => 'FCM token updated successfully']);
    }
}
