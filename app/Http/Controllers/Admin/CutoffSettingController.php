<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pengaturan tanggal cut-off payroll. */
class CutoffSettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.cutoff', [
            'cutoffDay' => AppSetting::cutoffDay(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cutoff_day' => ['required', 'integer', 'between:1,28'],
        ], [
            'cutoff_day.between' => 'Tanggal cut-off harus antara 1 sampai 28.',
        ]);

        AppSetting::setCutoffDay((int) $data['cutoff_day']);

        return back()->with('status', 'Tanggal cut-off diubah menjadi tanggal '.$data['cutoff_day'].'.');
    }
}
