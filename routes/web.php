<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\KompensaHubController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\RecurringDeductionController;
use App\Http\Controllers\PushTokenController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\ProfileChangeController;
use App\Http\Controllers\Admin\AttendanceLockController;
use App\Http\Controllers\Admin\CutoffSettingController;
use App\Http\Controllers\Admin\SplController;
use App\Http\Controllers\Admin\LocationEventController;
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
use App\Http\Controllers\AttendanceFlowController;
use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('push-tokens', [PushTokenController::class, 'store'])->name('push-tokens.store');

    // Home untuk semua user: sapaan, absen, dan status hari ini
    Route::get('/', fn () => view('home'))->name('home');
    // Detail pengumuman: hanya yang sudah terbit dan belum berakhir
    Route::get('/pengumuman/{announcement}', fn (int $announcement) => view('pengumuman.show', [
        'announcement' => \App\Models\Announcement::active()->findOrFail($announcement),
    ]))->name('pengumuman.show');
    // Dashboard admin: hanya untuk yang punya izin dashboard.view (dibuka dari menu Profil)
    Route::get('/dashboard', fn () => view('dashboard'))->middleware('permission:dashboard.view')->name('dashboard');

    // Absen karyawan
    Route::get('/absen', [AttendanceController::class, 'show'])->name('absen.show');
    Route::get('/riwayat', [AttendanceHistoryController::class, 'index'])->name('riwayat.index');
    Route::get('/kalender', [KalenderController::class, 'index'])->middleware('permission:kalender.view')->name('kalender.index');
    Route::post('/absen/check-in', [AttendanceController::class, 'checkIn'])->name('absen.check-in');
    Route::post('/absen/check-out', [AttendanceController::class, 'checkOut'])->name('absen.check-out');

    // Alur absen dari Home: cek lokasi, lalu foto (Work On dan Work Off)
    Route::get('/absen/lokasi/{jenis}', [AttendanceFlowController::class, 'locate'])->whereIn('jenis', ['check_in', 'check_out'])->name('absen.lokasi');
    Route::post('/absen/lokasi/{jenis}', [AttendanceFlowController::class, 'verify'])->whereIn('jenis', ['check_in', 'check_out'])->name('absen.lokasi.verify');
    Route::get('/absen/lokasi-gagal', [AttendanceFlowController::class, 'failed'])->name('absen.lokasi.gagal');
    Route::get('/absen/foto/{jenis}', [AttendanceFlowController::class, 'photo'])->whereIn('jenis', ['check_in', 'check_out'])->name('absen.foto');

    // Pengajuan karyawan: koreksi absen, dinas, izin/cuti/sakit
    // Kompensa (payroll): slip gaji, pinjaman, potongan rutin milik sendiri via backend token exchange
    Route::get('/kompensa', [KompensaHubController::class, 'index'])->name('kompensa.index');
    Route::get('/slip-gaji', [PayslipController::class, 'index'])->name('payslips.index');
    Route::get('/slip-gaji/{payslip}/pdf', [PayslipController::class, 'pdf'])->name('payslips.pdf');
    Route::get('/slip-gaji/{payslip}', [PayslipController::class, 'show'])->name('payslips.show');
    // Pinjaman Kompensa: view saja (read-only). Tidak ada create/cancel pengajuan dari Humora.
    Route::get('/pinjaman', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/pinjaman/{loanRef}', [LoanController::class, 'show'])->where('loanRef', '^(?!buat$).+')->name('loans.show');
    Route::get('/potongan-rutin', [RecurringDeductionController::class, 'index'])->name('deductions.index');

    // Nilai assessment milik sendiri (read-only, diisi manual oleh admin)
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])->name('assessments.show');

    Route::get('/pengajuan', [SubmissionController::class, 'index'])->name('pengajuan.index');
    Route::post('/pengajuan/koreksi', [SubmissionController::class, 'storeCorrection'])->name('pengajuan.correction');
    Route::get('/pengajuan/koreksi/{correction}', [SubmissionController::class, 'showCorrection'])->name('pengajuan.correction.show');
    Route::post('/pengajuan/dinas', [SubmissionController::class, 'storeTrip'])->name('pengajuan.trip');
    Route::post('/pengajuan/cuti', [SubmissionController::class, 'storeLeave'])->name('pengajuan.leave');
    Route::post('/pengajuan/lembur', [SubmissionController::class, 'storeOvertime'])->name('pengajuan.overtime');

    // Notifikasi: tandai sudah dibaca lalu buka tautannya (mis. ajukan koreksi)
    Route::post('/notifikasi/{id}/baca', [NotificationController::class, 'read'])->name('notifikasi.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/pribadi', [ProfileController::class, 'personal'])->name('profile.personal');
    Route::get('/profile/identitas', [ProfileController::class, 'identity'])->name('profile.identity');
    Route::get('/profile/karyawan', [ProfileController::class, 'employee'])->name('profile.employee');
    Route::get('/profile/pribadi/ubah', [ProfileChangeController::class, 'editPersonal'])->middleware('permission:profil.edit')->name('profile.personal.edit');
    Route::post('/profile/pribadi/ubah', [ProfileChangeController::class, 'updatePersonal'])->middleware('permission:profil.edit')->name('profile.personal.update');
    Route::get('/profile/identitas/ubah', [ProfileChangeController::class, 'editIdentity'])->middleware('permission:profil.edit')->name('profile.identity.edit');
    Route::post('/profile/identitas/ubah', [ProfileChangeController::class, 'updateIdentity'])->middleware('permission:profil.edit')->name('profile.identity.update');
    Route::get('/profile/karyawan/ubah', [ProfileChangeController::class, 'editEmployee'])->middleware('permission:profil.edit')->name('profile.employee.edit');
    Route::post('/profile/karyawan/ubah', [ProfileChangeController::class, 'updateEmployee'])->middleware('permission:profil.edit')->name('profile.employee.update');
    Route::get('/profile/keamanan', [ProfileController::class, 'security'])->middleware('permission:akun.setting')->name('profile.security');
    Route::post('/profile/lupa-password', [ProfileController::class, 'sendPasswordReset'])->middleware(['permission:akun.setting', 'throttle:3,1'])->name('profile.password-reset');
    // Setiap fitur Muslim Daily punya URL sendiri; halamannya sama, tampilan dipilih lewat $view
    Route::prefix('muslim-daily')->group(function () {
        Route::get('/', fn () => view('muslim.index', ['view' => 'home', 'surah' => null]))->name('muslim.index');
        Route::get('/al-quran', fn () => view('muslim.index', ['view' => 'quran', 'surah' => null]))->name('muslim.quran');
        Route::get('/al-quran/{surah}', fn (int $surah) => view('muslim.index', ['view' => 'surah', 'surah' => min(max($surah, 1), 114)]))->name('muslim.surah');
        Route::get('/doa-harian', fn () => view('muslim.index', ['view' => 'doa', 'surah' => null]))->name('muslim.doa');
        Route::get('/doa-harian/{grup}', fn (string $grup) => view('muslim.index', ['view' => 'doa', 'surah' => $grup]))->name('muslim.doa.grup');
        Route::get('/murottal', fn () => view('muslim.index', ['view' => 'murottal', 'surah' => null]))->name('muslim.murottal');
        Route::get('/bookmark', fn () => view('muslim.index', ['view' => 'bookmark', 'surah' => null]))->name('muslim.bookmark');
        Route::get('/jadwal-shalat', fn () => view('muslim.index', ['view' => 'shalat', 'surah' => null]))->name('muslim.shalat');
    });
    Route::get('/kontak', [KontakController::class, 'index'])->middleware('permission:kontak.view')->name('kontak.index');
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
    Route::get('employees/export', [EmployeeController::class, 'export'])->middleware('permission:employees.export')->name('employees.export');
    Route::resource('employees', EmployeeController::class)->middleware('permission:employees.manage');

    // Persetujuan perubahan data pribadi dan karyawan (HR)
    Route::middleware("permission:profil.approve")->group(function () {
        Route::get("perubahan-profil", [ProfileChangeController::class, "index"])->name("profile-changes.index");
        Route::post("perubahan-profil/{changeRequest}/setujui", [ProfileChangeController::class, "approve"])->name("profile-changes.approve");
        Route::post("perubahan-profil/{changeRequest}/tolak", [ProfileChangeController::class, "reject"])->name("profile-changes.reject");
    });

    // Persetujuan pengajuan (satuan dan massal)
    Route::middleware('permission:submissions.review|overtime.review')->group(function () {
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
    Route::middleware('permission:attendance.logs.export')->group(function () {
        Route::get('logs/export', [AttendanceLogController::class, 'export'])->name('logs.export');
    });
    Route::middleware('permission:attendance.logs.edit')->group(function () {
        Route::get('logs/{attendance}/edit', [AttendanceLogController::class, 'edit'])->name('logs.edit');
        Route::put('logs/{attendance}', [AttendanceLogController::class, 'update'])->name('logs.update');
    });

    // Pengumuman yang tampil di Home
    Route::middleware('permission:announcements.manage')->group(function () {
        Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
        Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
        Route::get('announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
        Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
        Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });

    // Nilai assessment karyawan: input manual oleh admin, satu karyawan bisa banyak link/nilai
    Route::get('assessments/import/template', [AdminAssessmentController::class, 'template'])->name('assessments.import.template')->middleware('permission:assessments.manage');
    Route::get('assessments/import', [AdminAssessmentController::class, 'import'])->name('assessments.import')->middleware('permission:assessments.manage');
    Route::post('assessments/import/preview', [AdminAssessmentController::class, 'preview'])->name('assessments.import.preview')->middleware('permission:assessments.manage');
    Route::post('assessments/import', [AdminAssessmentController::class, 'storeImport'])->name('assessments.import.store')->middleware('permission:assessments.manage');
    Route::resource('assessments', AdminAssessmentController::class)
        ->except(['show'])->middleware('permission:assessments.manage');

    // Lokasi absen khusus (event): semua karyawan boleh absen di cabang tertentu pada rentang tanggal
    Route::middleware('permission:attendance.location_events')->group(function () {
        Route::get('location-events', [LocationEventController::class, 'index'])->name('location-events.index');
        Route::post('location-events', [LocationEventController::class, 'store'])->name('location-events.store');
        Route::delete('location-events/{locationEvent}', [LocationEventController::class, 'destroy'])->name('location-events.destroy');
    });

    // Kunci absensi per cut-off payroll
    Route::middleware('permission:attendance.lock')->group(function () {
        Route::get('locks', [AttendanceLockController::class, 'index'])->name('locks.index');
        Route::post('locks', [AttendanceLockController::class, 'store'])->name('locks.store');
    });

    // Pengaturan cut-off payroll
    Route::middleware('permission:settings.cutoff')->group(function () {
        Route::get('settings/cutoff', [CutoffSettingController::class, 'index'])->name('settings.cutoff.index');
        Route::put('settings/cutoff', [CutoffSettingController::class, 'update'])->name('settings.cutoff.update');
    });

    // Surat perintah lembur (SPL): terbit otomatis saat pengajuan lembur disetujui
    Route::middleware('permission:spl.view')->group(function () {
        Route::get('spl', [SplController::class, 'index'])->name('spl.index');
        Route::get('spl/{overtime}', [SplController::class, 'show'])->name('spl.show');
    });

    // Rekap
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
    Route::middleware('permission:reports.detail')->group(function () {
        Route::get('reports/{employee}/detail', [ReportController::class, 'detail'])->name('reports.detail');
    });

    // Pengguna dan akses: atur role, cabang, dan reset password
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('users', [UserAccessController::class, 'index'])->name('users.index');
        Route::get('users/{user}/edit', [UserAccessController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserAccessController::class, 'update'])->name('users.update');
        Route::put('users/{user}/employee', [UserAccessController::class, 'linkEmployee'])->middleware('permission:users.link_employee')->name('users.employee');
        Route::delete('users/{user}', [UserAccessController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');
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
