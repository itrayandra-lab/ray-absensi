<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLock;
use App\Services\AttendanceReminderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Kunci absensi per cut-off payroll. Kunci hanya bisa diperpanjang ke depan. */
class AttendanceLockController extends Controller
{
    public function index(): View
    {
        $current = AttendanceLock::latest();

        return view('admin.locks.index', [
            'current' => $current,
            'suggested' => AttendanceReminderService::lastCutoff(now())->toDateString(),
            'history' => AttendanceLock::with('locker')->latest()->limit(12)->get(),
            'openMissing' => Attendance::where('flag_missing_checkout', true)
                ->when($current, fn ($q) => $q->whereDate('work_date', '>', $current->locked_through->toDateString()))
                ->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $current = AttendanceLock::latest();
        $minDate = $current ? $current->locked_through->copy()->addDay()->toDateString() : null;

        $data = $request->validate([
            'locked_through' => [
                'required', 'date', 'before_or_equal:today',
                $minDate ? 'after_or_equal:'.$minDate : 'after:1970-01-01',
            ],
        ], [
            'locked_through.after_or_equal' => 'Kunci hanya bisa diperpanjang. Tanggal harus setelah '.($current?->locked_through->translatedFormat('d F Y') ?? '').'.',
            'locked_through.before_or_equal' => 'Tanggal kunci tidak boleh melewati hari ini.',
        ]);

        AttendanceLock::create([
            'locked_through' => Carbon::parse($data['locked_through'])->toDateString(),
            'locked_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Absensi sampai '.Carbon::parse($data['locked_through'])->translatedFormat('d F Y').' dikunci.');
    }
}
