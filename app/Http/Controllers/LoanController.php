<?php

namespace App\Http\Controllers;

use App\Services\KompensaApiException;
use App\Services\KompensaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pinjaman karyawan di Kompensa: daftar & detail (read-only / view saja). Data dimuat via AJAX (lazy) oleh view. */
class LoanController extends Controller
{
    public function index(Request $request, KompensaClient $client): View|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        // Muat halaman biasa dulu (shell); data diambil terpisah via AJAX supaya loading tidak memblokir halaman.
        if (! $request->ajax() && ! $request->expectsJson()) {
            return view('kompensa.loans.index');
        }

        try {
            $data = $client->get('/api/me/loans');
        } catch (KompensaApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'errorCode' => $e->errorCode, 'apiMessage' => $e->apiMessage, 'detail' => $e->detail], $e->status ?: 502);
        }

        return response()->json(['loans' => $data['loans'] ?? []]);
    }

    public function show(string $loanRef, Request $request, KompensaClient $client): View|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if (! $request->ajax() && ! $request->expectsJson()) {
            return view('kompensa.loans.show');
        }

        try {
            $data = $client->get('/api/me/loans/'.rawurlencode($loanRef));
        } catch (KompensaApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'errorCode' => $e->errorCode, 'apiMessage' => $e->apiMessage, 'detail' => $e->detail], $e->status ?: 502);
        }

        return response()->json(['loan' => $data['loan'] ?? []]);
    }
}
