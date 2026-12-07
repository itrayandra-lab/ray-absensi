<?php

namespace App\Http\Controllers;

use App\Models\PushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Menyimpan token FCM dari browser. Satu token hanya tercatat sekali, milik user yang terakhir login di perangkat itu. */
class PushTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);

        PushToken::updateOrCreate(['token' => $data['token']], ['user_id' => $request->user()->id]);

        return response()->json(['ok' => true]);
    }
}
