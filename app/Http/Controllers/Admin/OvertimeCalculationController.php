<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Overtime\OvertimeCalculationRule;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OvertimeCalculationController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:master.manage');
    }

    public function index(Request $request): View
    {
        // Ambil setting yang aktif, atau buat default jika belum ada
        $setting = OvertimeCalculationRule::first();
        
        if (!$setting) {
            $setting = new OvertimeCalculationRule([
                'name' => 'Pengaturan Lembur',
                'threshold_check_in' => '08:00:00',
                'overtime_start_before' => '17:01:00',
                'overtime_start_after' => '17:20:00',
                'is_active' => false, // Default non-aktif
                'sort_order' => 0,
            ]);
        }

        return view('admin.overtime_calculation.index', [
            'setting' => $setting,
            'companies' => Company::orderBy('nama')->get(),
            'branches' => Branch::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'threshold_check_in' => ['required', 'date_format:H:i'],
            'overtime_start_before' => ['required', 'date_format:H:i'],
            'overtime_start_after' => ['required', 'date_format:H:i'],
        ]);

        // Ambil setting yang ada atau buat baru
        $setting = OvertimeCalculationRule::first();
        
        if ($setting) {
            // Update setting yang ada
            $setting->update([
                'threshold_check_in' => $data['threshold_check_in'] . ':00',
                'overtime_start_before' => $data['overtime_start_before'] . ':00',
                'overtime_start_after' => $data['overtime_start_after'] . ':00',
            ]);
        } else {
            // Buat setting baru
            OvertimeCalculationRule::create([
                'name' => 'Pengaturan Lembur',
                'threshold_check_in' => $data['threshold_check_in'] . ':00',
                'overtime_start_before' => $data['overtime_start_before'] . ':00',
                'overtime_start_after' => $data['overtime_start_after'] . ':00',
                'is_active' => false, // Default non-aktif, user harus toggle manual
                'sort_order' => 0,
            ]);
        }

        return back()->with('status', 'Pengaturan lembur berhasil disimpan.');
    }

    public function toggle(Request $request): RedirectResponse
    {
        $isActive = $request->boolean('is_active');

        // Ambil atau buat setting
        $setting = OvertimeCalculationRule::first();
        
        if (!$setting) {
            // Jika belum ada setting, buat default
            OvertimeCalculationRule::create([
                'name' => 'Pengaturan Lembur',
                'threshold_check_in' => '08:00:00',
                'overtime_start_before' => '17:01:00',
                'overtime_start_after' => '17:20:00',
                'is_active' => $isActive,
                'sort_order' => 0,
            ]);
        } else {
            // Update status aktif
            $setting->update(['is_active' => $isActive]);
        }

        $message = $isActive 
            ? 'Aturan overtime calculation diaktifkan. Perhitungan lembur sekarang menggunakan setting ini.'
            : 'Aturan overtime calculation dinonaktifkan. Perhitungan lembur menggunakan jam dari pengajuan.';

        return back()->with('status', $message);
    }
}
