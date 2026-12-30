<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappVerification;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Daftar verifikasi nomor WhatsApp karyawan (OTP bulanan). */
class WhatsappVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $query = WhatsappVerification::with(['user', 'employee.branch'])
            ->latest('verified_at')
            ->orderByDesc('id');

        $query = ListQuery::search($query, $request, [
            'phone', 'user.name', 'employee.name', 'employee.employee_code',
        ]);

        $verifications = ListQuery::paginate($query, $request);

        return view('admin.whatsapp-verifications.index', compact('verifications'));
    }
}
