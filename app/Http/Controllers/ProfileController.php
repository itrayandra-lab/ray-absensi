<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ProfileChangeRequest;
use App\Models\User;
use App\Services\KompensaClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Menu profil (daftar kelompok informasi, seperti halaman Settings). */
    public function edit(Request $request): View
    {
        return view('profile.edit', $this->context($request));
    }

    /** Data pribadi karyawan (read-only): identitas, kontak, rekening, dan BPJS. */
    public function personal(Request $request): View
    {
        return view('profile.personal', $this->context($request));
    }

    /** Identitas & rekening (read-only): NIK, NPWP, rekening, dan BPJS. */
    public function identity(Request $request): View
    {
        return view('profile.identity', $this->context($request));
    }

    /** Data karyawan (read-only, dari database): perusahaan, divisi, dan jadwal. */
    public function employee(Request $request): View
    {
        return view('profile.employee', $this->context($request));
    }

    /** Halaman Keamanan akun: ganti password dan hapus akun. */
    public function security(Request $request): View
    {
        return view('profile.security', $this->context($request));
    }

    /** Hapus akun. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Cabut employee access token Kompensa sesi ini sebelum akun dihapus
        app(KompensaClient::class)->revokeSessionToken();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /** Kirim link reset password ke email akun yang sedang login. */
    public function sendPasswordReset(Request $request): RedirectResponse
    {
        $email = $request->user()->email;
        if (! $email) {
            return back()->with('error', 'Akun ini belum punya email. Hubungi HR untuk mengisi email Anda.');
        }

        $status = Password::sendResetLink(['email' => $email]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Link reset password sudah dikirim ke email akun Anda.')
            : back()->with('error', __($status));
    }

    /** Data yang dipakai semua halaman profil. */
    private function context(Request $request): array
    {
        $u = $request->user();
        $e = $u->employee;

        $roleLabels = [
            User::ROLE_HR => 'HR',
            User::ROLE_SUPER_ADMIN => 'Super Admin',
            User::ROLE_BRANCH_ADMIN => 'Admin Cabang',
            User::ROLE_EMPLOYEE => 'Karyawan',
        ];
        $statusLabels = [
            Employee::STATUS_ACTIVE => 'Aktif',
            'Resigned' => 'Resign',
            'Terminated' => 'Diberhentikan',
        ];

        $initials = collect(explode(' ', trim($u->name)))
            ->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');

        $roleText = $u->roles->map(fn ($r) => $roleLabels[$r->name] ?? $r->name)->implode(', ') ?: 'Karyawan';

        $personalRows = [];
        $identityRows = [];
        $employeeRows = [];
        if ($e) {
            $e->load(['company.holding', 'division', 'branch', 'workSchedule.days', 'position']);

            // Data diri: nama, kelahiran, kontak, dan alamat (hanya pemilik akun yang melihat)
            $personalRows = [
                ['Nama lengkap', $e->name],
                ['Jenis kelamin', $e->gender ?? '-'],
                ['Tanggal lahir', $e->birth_date?->translatedFormat('d F Y') ?? '-'],
                ['Tempat lahir', $e->place_of_birth ?? '-'],
                ['Agama', $e->religion ?? '-'],
                ['Email kontak', $e->email ?? '-'],
                ['Telepon', $e->phone ?? '-'],
                ['Telepon tambahan', $e->additional_phone ?? '-'],
                ['Alamat KTP', $e->citizen_address ?? '-'],
                ['Alamat domisili', $e->residential_address ?? '-'],
                ['Kode pos', $e->postal_code ?? '-'],
            ];

            // Identitas & rekening: NIK, NPWP, rekening bank, dan BPJS
            $identityRows = [
                ['NIK', $e->nik ?? '-'],
                ['NPWP', $e->npwp ?? '-'],
                ['Nama bank', $e->bank_name ?? '-'],
                ['Nomor rekening', $e->bank_account ?? '-'],
                ['Pemilik rekening', $e->bank_account_holder ?? '-'],
                ['No. BPJS Ketenagakerjaan', $e->bpjs_ketenagakerjaan ?? '-'],
                ['Tanggal BPJS Ketenagakerjaan', $e->bpjs_ketenagakerjaan_date?->translatedFormat('d F Y') ?? '-'],
                ['No. BPJS Kesehatan', $e->bpjs_kesehatan ?? '-'],
                ['Tanggal BPJS Kesehatan', $e->bpjs_kesehatan_date?->translatedFormat('d F Y') ?? '-'],
            ];

            $employeeRows = [
                ['ID karyawan', $e->employee_code],
                ['Status', $statusLabels[$e->status] ?? $e->status],
                ['Perusahaan', $e->company?->nama ?? '-'],
                ['Holding', $e->company?->holding?->name ?? '-'],
                ['Divisi', $e->division?->name ?? '-'],
                ['Jabatan', $e->position?->name ?? '-'],
                ['Tanggal masuk', $e->join_date?->translatedFormat('d F Y') ?? '-'],
            ];
            array_push($employeeRows,
                ['Cabang absen', ($e->allowedBranches()->pluck('name')->implode(', ')) ?: 'Belum ada cabang absen. Hubungi HR.'],
                ['Template jam kerja', $e->workSchedule ? $e->workSchedule->name.' · '.$e->workSchedule->summary() : 'Belum diatur'],
            );
        }

        return [
            'user' => $u,
            'employee' => $e,
            'pendingPersonal' => $e ? ProfileChangeRequest::where('employee_id', $e->id)->where('section', ProfileChangeRequest::SECTION_PERSONAL)->pending()->first() : null,
            'pendingIdentity' => $e ? ProfileChangeRequest::where('employee_id', $e->id)->where('section', ProfileChangeRequest::SECTION_IDENTITY)->pending()->first() : null,
            'pendingEmployee' => $e ? ProfileChangeRequest::where('employee_id', $e->id)->where('section', ProfileChangeRequest::SECTION_EMPLOYEE)->pending()->first() : null,
            'roleLabel' => $roleText,
            'initials' => $initials,
            'personalRows' => $personalRows,
            'identityRows' => $identityRows,
            'employeeRows' => $employeeRows,
        ];
    }

}
