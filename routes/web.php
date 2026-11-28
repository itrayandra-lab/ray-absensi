<?php

use App\Http\Controllers\Admin\AttendanceLogController;
use App\Http\Controllers\Admin\AttendanceReviewController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\SubmissionReviewController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\ProfileController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

    // Absen karyawan
    Route::get('/absen', [AttendanceController::class, 'show'])->name('absen.show');
    Route::get('/riwayat', [AttendanceHistoryController::class, 'index'])->name('riwayat.index');
    Route::post('/absen/check-in', [AttendanceController::class, 'checkIn'])->name('absen.check-in');
    Route::post('/absen/check-out', [AttendanceController::class, 'checkOut'])->name('absen.check-out');

    // Pengajuan karyawan: koreksi absen, dinas, izin/cuti/sakit
    Route::get('/pengajuan', [SubmissionController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan/koreksi', [SubmissionController::class, 'storeCorrection'])->name('pengajuan.correction');
    Route::post('/pengajuan/dinas', [SubmissionController::class, 'storeTrip'])->name('pengajuan.trip');
    Route::post('/pengajuan/cuti', [SubmissionController::class, 'storeLeave'])->name('pengajuan.leave');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/akun', [ProfileController::class, 'account'])->name('profile.account');
    Route::get('/profile/karyawan', [ProfileController::class, 'employee'])->name('profile.employee');
    Route::get('/profile/keamanan', [ProfileController::class, 'security'])->name('profile.security');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:'.User::ROLE_SUPER_ADMIN.','.User::ROLE_BRANCH_ADMIN])->group(function () {
    // Master cabang & template jam kerja: hanya super admin
    Route::middleware('role:'.User::ROLE_SUPER_ADMIN)->group(function () {
        Route::resource('branches', BranchController::class)->except(['show']);
        Route::resource('work-schedules', WorkScheduleController::class)->except(['show'])->parameters(['work-schedules' => 'workSchedule']);
        Route::resource('positions', PositionController::class)->except(['show']);
        Route::resource('companies', CompanyController::class)->except(['show']);
        Route::resource('divisions', DivisionController::class)->except(['show']);
        Route::get('holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('holidays', [HolidayController::class, 'store'])->name('holidays.store');
        Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
    });

    // Karyawan: super admin semua cabang, branch admin cabangnya sendiri
    Route::resource('employees', EmployeeController::class)->except(['show']);

    // Persetujuan pengajuan karyawan
    Route::get('pengajuan', [SubmissionReviewController::class, 'index'])->name('pengajuan.index');
    Route::post('pengajuan/{type}/{id}/decide', [SubmissionReviewController::class, 'decide'])->name('pengajuan.decide');

    // Review absensi & rekap
    Route::get('attendances', [AttendanceReviewController::class, 'index'])->name('attendances.index');
    Route::get('logs', [AttendanceLogController::class, 'index'])->name('logs.index');
    Route::middleware('role:'.User::ROLE_SUPER_ADMIN)->group(function () {
        Route::get('logs/{attendance}/edit', [AttendanceLogController::class, 'edit'])->name('logs.edit');
        Route::put('logs/{attendance}', [AttendanceLogController::class, 'update'])->name('logs.update');
    });
    Route::post('attendances/{attendance}/review', [AttendanceReviewController::class, 'review'])->name('attendances.review');
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
});

require __DIR__.'/auth.php';
