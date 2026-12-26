<?php

namespace App\Http\Controllers;

use App\Services\KompensaApiException;
use App\Services\KompensaClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Slip gaji karyawan dari Kompensa (read-only, milik pemilik token). Data dimuat via AJAX (lazy) oleh view. */
class PayslipController extends Controller
{
    public function index(Request $request, KompensaClient $client): View|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $request->validate(['period' => ['nullable', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);

        // Muat halaman biasa dulu (shell); data diambil terpisah via AJAX supaya loading tidak memblokir halaman.
        // Periode selalu per bulan; default = bulan ini (halaman biasa maupun AJAX).
        $period = $request->query('period') ?? now()->format('Y-m');

        if (! $request->ajax() && ! $request->expectsJson()) {
            return view('kompensa.payslips.index', ['period' => $period]);
        }

        try {
            $data = $client->get('/api/me/payslips', ['period' => $period]);
        } catch (KompensaApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'errorCode' => $e->errorCode, 'apiMessage' => $e->apiMessage, 'detail' => $e->detail], $e->status ?: 502);
        }

        return response()->json(['payslips' => $data['payslips'] ?? []]);
    }

    public function show(int $payslip, KompensaClient $client): View|JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if (! request()->ajax() && ! request()->expectsJson()) {
            return view('kompensa.payslips.show');
        }

        try {
            $data = $client->get("/api/me/payslips/{$payslip}");
        } catch (KompensaApiException $e) {
            return response()->json(['message' => $e->getMessage(), 'errorCode' => $e->errorCode, 'apiMessage' => $e->apiMessage, 'detail' => $e->detail], $e->status ?: 502);
        }

        return response()->json(['payslip' => $data['payslip'] ?? []]);
    }

    public function pdf(int $payslip, KompensaClient $client): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        try {
            $response = $client->pdf("/api/me/payslips/{$payslip}/pdf");
        } catch (KompensaApiException $e) {
            return redirect()->route('payslips.show', $payslip)->with('error', $e->getMessage());
        }

        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="slip-gaji-'.$payslip.'.pdf"',
        ];
        if ($checksum = $response->header('X-Content-SHA256')) {
            $headers['X-Content-SHA256'] = $checksum;
        }

        return response()->streamDownload(function () use ($response) {
            echo $response->body();
        }, 'slip-gaji-'.$payslip.'.pdf', $headers);
    }
}
