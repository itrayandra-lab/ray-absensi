<?php

use App\Http\Controllers\Admin\AttendanceLogController;
use App\Http\Controllers\Admin\AttendanceReviewController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SubmissionReviewController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Home untuk semua user: sapaan, absen, dan status hari ini
    Route::get('/', fn () => view('home'))->name('home');
    // Dashboard admin: hanya untuk yang punya izin dashboard.view (dibuka dari menu Profil)
    Route::get('/dashboard', fn () => view('dashboard'))->middleware('permission:dashboard.view')->name('dashboard');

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

// Area admin: setiap menu dibatasi permission. Role bisa diatur lewat menu Role & Permission.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'permission:admin.access'])->group(function () {
    // Master data
    Route::middleware('permission:master.manage')->group(function () {
        Route::resource('work-schedules', WorkScheduleController::class)->except(['show'])->parameters(['work-schedules' => 'workSchedule']);
        Route::resource('positions', PositionController::class)->except(['show']);
        Route::resource('companies', CompanyController::class)->except(['show']);
        Route::resource('divisions', DivisionController::class)->except(['show']);
    });
    Route::middleware('permission:branches.manage')->group(function () {
        Route::resource('branches', BranchController::class)->except(['show']);
    });
    Route::middleware('permission:holidays.manage')->group(function () {
        Route::get('holidays', [HolidayController::class, 'index'])->name('holidays.index');
        Route::post('holidays', [HolidayController::class, 'store'])->name('holidays.store');
        Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
    });

    // Karyawan
    Route::resource('employees', EmployeeController::class)->except(['show'])->middleware('permission:employees.manage');

    // Persetujuan pengajuan (satuan dan massal)
    Route::middleware('permission:submissions.review')->group(function () {
        Route::get('pengajuan', [SubmissionReviewController::class, 'index'])->name('pengajuan.index');
        Route::post('pengajuan/{type}/{id}/decide', [SubmissionReviewController::class, 'decide'])->name('pengajuan.decide');
        Route::post('pengajuan/bulk-decide', [SubmissionReviewController::class, 'bulkDecide'])->name('pengajuan.bulk-decide');
    });

    // Review absensi
    Route::middleware('permission:attendance.review')->group(function () {
        Route::get('attendances', [AttendanceReviewController::class, 'index'])->name('attendances.index');
        Route::post('attendances/{attendance}/review', [AttendanceReviewController::class, 'review'])->name('attendances.review');
        Route::post('attendances/bulk-review', [AttendanceReviewController::class, 'bulkReview'])->name('attendances.bulk-review');
    });

    // Log absensi
    Route::middleware('permission:attendance.logs.view')->group(function () {
        Route::get('logs', [AttendanceLogController::class, 'index'])->name('logs.index');
    });
    Route::middleware('permission:attendance.logs.edit')->group(function () {
        Route::get('logs/{attendance}/edit', [AttendanceLogController::class, 'edit'])->name('logs.edit');
        Route::put('logs/{attendance}', [AttendanceLogController::class, 'update'])->name('logs.update');
    });

    // Rekap
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

    // Pengguna dan akses: atur role, cabang, dan reset password
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('users', [UserAccessController::class, 'index'])->name('users.index');
        Route::get('users/{user}/edit', [UserAccessController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserAccessController::class, 'update'])->name('users.update');
    });

    // Role dan permission
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
});

require __DIR__.'/auth.php';
