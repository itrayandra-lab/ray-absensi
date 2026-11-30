<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Menu profil (daftar kelompok informasi, seperti halaman Settings). */
    public function edit(Request $request): View
    {
        return view('profile.edit', $this->context($request));
    }

    /** Halaman Ubah profil: data akun dan form nama serta email. */
    public function account(Request $request): View
    {
        return view('profile.account', $this->context($request));
    }

    /** Halaman Data karyawan (read-only, dari database). */
    public function employee(Request $request): View
    {
        return view('profile.employee', $this->context($request));
    }

    /** Halaman Keamanan akun: ganti password dan hapus akun. */
    public function security(Request $request): View
    {
        return view('profile.security', $this->context($request));
    }

    /** Update profil (nama dan email). */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.account')->with('status', 'profile-updated');
    }

    /** Hapus akun. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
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

        $accountRows = [
            ['Nama akun', $u->name],
            ['Email login', $u->email ?? '-'],
            ['Peran', $roleText],
            ['Cabang admin', $u->branch?->name ?? '-'],
            ['Terdaftar sejak', $u->created_at?->translatedFormat('d F Y') ?? '-'],
        ];

        $employeeRows = [];
        if ($e) {
            $e->load(['company.holding', 'division', 'branch', 'workSchedule.days', 'position', 'permittedBranches']);
            $employeeRows = [
                ['ID karyawan', $e->employee_code],
                ['Nama lengkap', $e->name],
                ['Status', $statusLabels[$e->status] ?? $e->status],
                ['Perusahaan', $e->company?->nama ?? '-'],
                ['Holding', $e->company?->holding?->name ?? '-'],
                ['Divisi', $e->division?->name ?? '-'],
                ['Jabatan', $e->position?->name ?? '-'],
                ['Email kontak', $e->email ?? '-'],
                ['Telepon', $e->phone ?? '-'],
                ['Tanggal masuk', $e->join_date?->translatedFormat('d F Y') ?? '-'],
                ['Cabang absen', ($e->allowedBranches()->pluck('name')->implode(', ')) ?: 'Belum ada cabang yang menerima perusahaan Anda'],
                ['Lokasi izin tambahan', $e->permittedBranches->pluck('name')->implode(', ') ?: '-'],
                ['Template jam kerja', $e->workSchedule ? $e->workSchedule->name.' · '.$e->workSchedule->summary() : 'Belum diatur'],
            ];
        }

        return [
            'user' => $u,
            'employee' => $e,
            'roleLabel' => $roleText,
            'initials' => $initials,
            'accountRows' => $accountRows,
            'employeeRows' => $employeeRows,
        ];
    }
}
