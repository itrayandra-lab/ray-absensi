<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AssessmentController as AdminAssessmentController;
use App\Http\Controllers\Admin\AttendanceLockController;
use App\Http\Controllers\Admin\AttendanceLogController;
use App\Http\Controllers\Admin\AttendanceReviewController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\CutoffSettingController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\LocationEventController;
use App\Http\Controllers\Admin\OvertimeCalculationController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SplController;
use App\Http\Controllers\Admin\SubmissionReviewController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Admin\WorkspaceMonitorController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceFlowController;
use App\Http\Controllers\AttendanceHistoryController;
use App\Http\Controllers\KalenderController;
use App\Http\Controllers\KontakController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\ProfileChangeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushTokenController;
use App\Http\Controllers\RecurringDeductionController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\WhatsappVerificationController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('push-tokens', [PushTokenController::class, 'store'])->name('push-tokens.store');

    // Home untuk semua user: sapaan, absen, dan status hari ini
    Route::get('/', fn () => view('home'))->name('home');

    // Verifikasi nomor WhatsApp lewat OTP (popup Home, sebulan sekali)
    Route::post('/whatsapp-otp/send', [WhatsappVerificationController::class, 'send'])->middleware('throttle:8,1')->name('whatsapp-otp.send');
    Route::post('/whatsapp-otp/verify', [WhatsappVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('whatsapp-otp.verify');
    Route::post('/whatsapp-otp/dismiss', [WhatsappVerificationController::class, 'dismiss'])->name('whatsapp-otp.dismiss');
    // Detail pengumuman: hanya yang sudah terbit dan belum berakhir
    Route::get('/announcements/{announcement}', fn (int $announcement) => view('pengumuman.show', [
        'announcement' => \App\Models\Announcement::active()->findOrFail($announcement),
    ]))->name('pengumuman.show');
    // Dashboard admin: hanya untuk yang punya izin dashboard.view (dibuka dari menu Profil)
    // Dashboard khusus admin: URL di bawah /admin, /dashboard lama dialihkan
    Route::redirect('/dashboard', '/admin/dashboard');
    Route::get('/admin/dashboard', fn () => view('dashboard'))->middleware('permission:dashboard.view')->name('dashboard');

    // Absen karyawan
    Route::get('/attendance', [AttendanceController::class, 'show'])->name('absen.show');
    Route::get('/history', [AttendanceHistoryController::class, 'index'])->name('riwayat.index');
    Route::get('/calendar', [KalenderController::class, 'index'])->middleware('permission:kalender.view')->name('kalender.index');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('absen.check-in');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('absen.check-out');

    // Alur absen dari Home: cek lokasi, lalu foto (Work On dan Work Off)
    Route::get('/attendance/location/{jenis}', [AttendanceFlowController::class, 'locate'])->whereIn('jenis', ['check_in', 'check_out'])->name('absen.lokasi');
    Route::post('/attendance/location/{jenis}', [AttendanceFlowController::class, 'verify'])->whereIn('jenis', ['check_in', 'check_out'])->name('absen.lokasi.verify');
    Route::get('/attendance/location-failed', [AttendanceFlowController::class, 'failed'])->name('absen.lokasi.gagal');
    Route::get('/attendance/photo/{jenis}', [AttendanceFlowController::class, 'photo'])->whereIn('jenis', ['check_in', 'check_out'])->name('absen.foto');

    // Pengajuan karyawan: koreksi absen, dinas, izin/cuti/sakit
    // Kompensa (payroll): slip gaji, pinjaman, potongan rutin milik sendiri via backend token exchange.
    // Halaman hub /kompensa dihapus — menu langsung dari grid Aplikasi di dashboard.
    Route::middleware('permission:payslip.view')->group(function () {
        Route::get('/payslips', [PayslipController::class, 'index'])->name('payslips.index');
        Route::get('/payslips/{payslip}/pdf', [PayslipController::class, 'pdf'])->name('payslips.pdf');
        Route::get('/payslips/{payslip}', [PayslipController::class, 'show'])->name('payslips.show');
    });
    // Pinjaman Kompensa: view saja (read-only). Tidak ada create/cancel pengajuan dari Humora.
    Route::middleware('permission:loan.view')->group(function () {
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('/loans/{loanRef}', [LoanController::class, 'show'])->where('loanRef', '^(?!buat$).+')->name('loans.show');
    });
    Route::get('/deductions', [RecurringDeductionController::class, 'index'])->middleware('permission:deduction.view')->name('deductions.index');

    // Nilai assessment milik sendiri (read-only, diisi manual oleh admin)
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::get('/assessments/{assessment}', [AssessmentController::class, 'show'])->name('assessments.show');

    // Pengajuan karyawan: koreksi absen, dinas, izin/cuti/sakit
    Route::get('/requests', [SubmissionController::class, 'index'])->name('pengajuan.index');
    Route::post('/requests/corrections', [SubmissionController::class, 'storeCorrection'])->name('pengajuan.correction');
    Route::get('/requests/corrections/{correction}', [SubmissionController::class, 'showCorrection'])->name('pengajuan.correction.show');
    Route::get('/requests/submissions/{type}/{id}', [SubmissionController::class, 'showSubmission'])->name('pengajuan.submission.show');
    Route::post('/requests/business-trips', [SubmissionController::class, 'storeTrip'])->name('pengajuan.trip');
    Route::post('/requests/leaves', [SubmissionController::class, 'storeLeave'])->name('pengajuan.leave');
    Route::post('/requests/overtime', [SubmissionController::class, 'storeOvertime'])->name('pengajuan.overtime');

    // Notifikasi: tandai sudah dibaca lalu buka tautannya (mis. ajukan koreksi)
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifikasi.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/personal', [ProfileController::class, 'personal'])->name('profile.personal');
    Route::get('/profile/identity', [ProfileController::class, 'identity'])->name('profile.identity');
    Route::get('/profile/employee', [ProfileController::class, 'employee'])->name('profile.employee');
    Route::get('/profile/personal/edit', [ProfileChangeController::class, 'editPersonal'])->middleware('permission:profil.edit')->name('profile.personal.edit');
    Route::post('/profile/personal/edit', [ProfileChangeController::class, 'updatePersonal'])->middleware('permission:profil.edit')->name('profile.personal.update');
    Route::get('/profile/identity/edit', [ProfileChangeController::class, 'editIdentity'])->middleware('permission:profil.edit')->name('profile.identity.edit');
    Route::post('/profile/identity/edit', [ProfileChangeController::class, 'updateIdentity'])->middleware('permission:profil.edit')->name('profile.identity.update');
    Route::get('/profile/employee/edit', [ProfileChangeController::class, 'editEmployee'])->middleware('permission:profil.edit')->name('profile.employee.edit');
    Route::post('/profile/employee/edit', [ProfileChangeController::class, 'updateEmployee'])->middleware('permission:profil.edit')->name('profile.employee.update');
    Route::get('/profile/security', [ProfileController::class, 'security'])->middleware('permission:akun.setting')->name('profile.security');
    Route::post('/profile/forgot-password', [ProfileController::class, 'sendPasswordReset'])->middleware(['permission:akun.setting', 'throttle:3,1'])->name('profile.password-reset');
    // Setiap fitur Muslim Daily punya URL sendiri; halamannya sama, tampilan dipilih lewat $view
    Route::prefix('muslim-daily')->group(function () {
        Route::get('/', fn () => view('muslim.index', ['view' => 'home', 'surah' => null]))->name('muslim.index');
        Route::get('/quran', fn () => view('muslim.index', ['view' => 'quran', 'surah' => null]))->name('muslim.quran');
        Route::get('/quran/{surah}', fn (int $surah) => view('muslim.index', ['view' => 'surah', 'surah' => min(max($surah, 1), 114)]))->name('muslim.surah');
        Route::get('/daily-prayers', fn () => view('muslim.index', ['view' => 'doa', 'surah' => null]))->name('muslim.doa');
        Route::get('/daily-prayers/{grup}', fn (string $grup) => view('muslim.index', ['view' => 'doa', 'surah' => $grup]))->name('muslim.doa.grup');
        Route::get('/recitation', fn () => view('muslim.index', ['view' => 'murottal', 'surah' => null]))->name('muslim.murottal');
        Route::get('/bookmark', fn () => view('muslim.index', ['view' => 'bookmark', 'surah' => null]))->name('muslim.bookmark');
        Route::get('/prayer-times', fn () => view('muslim.index', ['view' => 'shalat', 'surah' => null]))->name('muslim.shalat');
    });
    // Ruang Kerja (karyawan): hub lalu tiap fitur. Tiap aksi punya permission sendiri
    Route::prefix('workspace')->name('workspace.')->controller(WorkspaceController::class)->group(function () {
        Route::get('worklogs', 'worklog')->middleware('permission:workspace.worklog.view')->name('worklog');
        Route::post('worklogs', 'storeWorklog')->name('worklog.store'); // create atau edit, dicek di controller
        Route::get('worklogs/{worklog}', 'showWorklog')->middleware('permission:workspace.worklog.detail')->name('worklog.show');
        Route::delete('worklogs/{worklog}', 'destroyWorklog')->middleware('permission:workspace.worklog.delete')->name('worklog.destroy');

        Route::get('tasks', 'tasks')->middleware('permission:workspace.task.view')->name('tasks');
        Route::post('tasks', 'storeTask')->middleware('permission:workspace.task.create')->name('tasks.store');
        Route::get('tasks/{task}', 'showTask')->middleware('permission:workspace.task.detail')->name('tasks.show');
        Route::patch('tasks/{task}', 'updateTask')->middleware('permission:workspace.task.edit')->name('tasks.update');
        Route::delete('tasks/{task}', 'destroyTask')->middleware('permission:workspace.task.delete')->name('tasks.destroy');

        Route::get('organization', 'organization')->middleware('permission:workspace.organization.view')->name('organization');
    });
    Route::get('/contacts', [KontakController::class, 'index'])->middleware('permission:kontak.view')->name('kontak.index');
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

    // Pantau Ruang Kerja
    Route::prefix('workspace')->name('workspace.')->controller(WorkspaceMonitorController::class)->group(function () {
        Route::middleware('permission:workspace.monitor.view')->group(function () {
            Route::get('worklogs', 'worklogs')->name('worklogs');
            Route::get('tasks', 'tasks')->name('tasks');
        });
        Route::get('organization', 'organization')->middleware('permission:workspace.organization.view')->name('organization');
        Route::get('employees/{employee}', 'employee')->middleware('permission:workspace.monitor.detail')->name('employee');
    });

    // Karyawan
    Route::get('employees/export', [EmployeeController::class, 'export'])->middleware('permission:employees.export')->name('employees.export');
    Route::resource('employees', EmployeeController::class)->middleware('permission:employees.manage');

    // Persetujuan perubahan data pribadi dan karyawan (HR)
    Route::middleware("permission:profil.approve")->group(function () {
        Route::get("profile-changes", [ProfileChangeController::class, "index"])->name("profile-changes.index");
        Route::post("profile-changes/{changeRequest}/approve", [ProfileChangeController::class, "approve"])->name("profile-changes.approve");
        Route::post("profile-changes/{changeRequest}/reject", [ProfileChangeController::class, "reject"])->name("profile-changes.reject");
    });

    // Persetujuan pengajuan (satuan dan massal)
    Route::middleware('permission:submissions.review|overtime.review')->group(function () {
        Route::get('requests', [SubmissionReviewController::class, 'index'])->name('pengajuan.index');
        Route::post('requests/{type}/{id}/decide', [SubmissionReviewController::class, 'decide'])->name('pengajuan.decide');
        Route::post('requests/bulk-decide', [SubmissionReviewController::class, 'bulkDecide'])->name('pengajuan.bulk-decide');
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
        Route::get('reports/outside', [ReportController::class, 'outside'])->name('reports.outside');
    });
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('reports/outside/export', [ReportController::class, 'outsideExport'])->name('reports.outside.export');
    });
    Route::middleware('permission:reports.import')->group(function () {
        Route::get('reports/import/template', [ReportController::class, 'importTemplate'])->name('reports.import.template');
        Route::get('reports/import', [ReportController::class, 'import'])->name('reports.import');
        Route::post('reports/import/preview', [ReportController::class, 'importPreview'])->name('reports.import.preview');
        Route::post('reports/import', [ReportController::class, 'importStore'])->name('reports.import.store');
        Route::get('reports/outside/import/template', [ReportController::class, 'outsideImportTemplate'])->name('reports.outside.import.template');
        Route::get('reports/outside/import', [ReportController::class, 'outsideImport'])->name('reports.outside-import');
        Route::post('reports/outside/import/preview', [ReportController::class, 'outsideImportPreview'])->name('reports.outside.import.preview');
        Route::post('reports/outside/import', [ReportController::class, 'outsideImportStore'])->name('reports.outside.import.store');
    });
    Route::middleware('permission:reports.detail')->group(function () {
        Route::get('reports/submission/{type}/{id}', [ReportController::class, 'submission'])->name('reports.submission');
        Route::delete('reports/submission/{type}/{id}/remove-date', [ReportController::class, 'removeDate'])->name('reports.submission.remove-date');
        Route::get('reports/{employee}/detail', [ReportController::class, 'detail'])->name('reports.detail');
    });
    // Edit absensi dari halaman detail report (permission sama dengan edit log absensi)
    Route::middleware('permission:attendance.logs.edit')->group(function () {
        Route::get('reports/{employee}/attendance/create', [ReportController::class, 'createAttendance'])->name('reports.attendance.create');
        Route::post('reports/{employee}/attendance', [ReportController::class, 'storeAttendance'])->name('reports.attendance.store');
        Route::get('reports/{employee}/attendance/{attendance}/edit', [ReportController::class, 'editAttendance'])->name('reports.attendance.edit');
        Route::put('reports/{employee}/attendance/{attendance}', [ReportController::class, 'updateAttendance'])->name('reports.attendance.update');
    });

    // Pengguna dan akses: atur role, cabang, dan reset password
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('users', [UserAccessController::class, 'index'])->name('users.index');
        Route::get('users/{user}/edit', [UserAccessController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserAccessController::class, 'update'])->name('users.update');
        Route::put('users/{user}/employee', [UserAccessController::class, 'linkEmployee'])->middleware('permission:users.link_employee')->name('users.employee');
        Route::delete('users/{user}', [UserAccessController::class, 'destroy'])->middleware('permission:users.delete')->name('users.destroy');
        Route::get('whatsapp-verifications', [\App\Http\Controllers\Admin\WhatsappVerificationController::class, 'index'])->name('whatsapp-verifications.index');
    });

    // Pengaturan Overtime Calculation (Settings - Single Form)
    Route::middleware('permission:master.manage')->group(function () {
        Route::get('overtime-calculation', [OvertimeCalculationController::class, 'index'])->name('overtime-calculation.index');
        Route::post('overtime-calculation', [OvertimeCalculationController::class, 'store'])->name('overtime-calculation.store');
        Route::post('overtime-calculation/toggle', [OvertimeCalculationController::class, 'toggle'])->name('overtime-calculation.toggle');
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

// URL lama (bahasa Indonesia) dialihkan ke URL bahasa Inggris. Hanya GET; form POST lama tidak dialihkan.
$moved = function (string $old, string $new): void {
    Route::get($old, function (Request $request) use ($new) {
        $url = preg_replace_callback('/\{(\w+)\}/', fn ($m) => $request->route($m[1]), $new);

        return redirect($url.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 301);
    });
};
foreach ([
    '/pengumuman/{a}' => '/announcements/{a}', '/absen' => '/attendance', '/absen/lokasi/{a}' => '/attendance/location/{a}',
    '/absen/lokasi-gagal' => '/attendance/location-failed', '/absen/foto/{a}' => '/attendance/photo/{a}',
    '/riwayat' => '/history', '/kalender' => '/calendar', '/kontak' => '/contacts',
    '/pengajuan' => '/requests', '/pengajuan/koreksi/{a}' => '/requests/corrections/{a}',
    '/profile/pribadi' => '/profile/personal', '/profile/identitas' => '/profile/identity', '/profile/karyawan' => '/profile/employee',
    '/profile/pribadi/ubah' => '/profile/personal/edit', '/profile/identitas/ubah' => '/profile/identity/edit', '/profile/karyawan/ubah' => '/profile/employee/edit',
    '/profile/keamanan' => '/profile/security',
    '/muslim-daily/al-quran' => '/muslim-daily/quran', '/muslim-daily/al-quran/{a}' => '/muslim-daily/quran/{a}',
    '/muslim-daily/doa-harian' => '/muslim-daily/daily-prayers', '/muslim-daily/doa-harian/{a}' => '/muslim-daily/daily-prayers/{a}',
    '/muslim-daily/murottal' => '/muslim-daily/recitation', '/muslim-daily/jadwal-shalat' => '/muslim-daily/prayer-times',
    '/admin/perubahan-profil' => '/admin/profile-changes', '/admin/pengajuan' => '/admin/requests',
    '/slip-gaji' => '/payslips', '/slip-gaji/{a}' => '/payslips/{a}', '/slip-gaji/{a}/pdf' => '/payslips/{a}/pdf',
    '/pinjaman' => '/loans', '/pinjaman/{a}' => '/loans/{a}', '/potongan-rutin' => '/deductions',
] as $old => $new) {
    $moved($old, $new);
}
