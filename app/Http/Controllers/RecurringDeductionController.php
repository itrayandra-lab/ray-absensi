<?php

namespace App\Http\Controllers;

use App\Services\KompensaApiException;
use App\Services\KompensaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Potongan rutin karyawan di Kompensa beserta riwayat realisasinya (read-only). Data dimuat via AJAX (lazy) oleh view. */
class RecurringDeductionController extends Controller
{
    public function index(Request $request, KompensaClient $client): View|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        // Muat halaman biasa dulu (shell); data diambil terpisah via AJAX supaya loading tidak memblokir halaman.
        if (! $request->ajax() && ! $request->expectsJson()) {
            return view('kompensa.deductions.index');
        }

        try {
            $data = $client->get('/api/me/recurring-deductions');
        } catch (KompensaApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'errorCode' => $e->errorCode, 'apiMessage' => $e->apiMessage, 'detail' => $e->detail], $e->status ?: 502);
        }

        return response()->json(['items' => $data['items'] ?? []]);
    }
}
