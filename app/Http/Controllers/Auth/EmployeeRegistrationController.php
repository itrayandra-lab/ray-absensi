<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Registrasi mandiri karyawan: pilih nama dari data yang sudah didaftarkan HR,
 * lalu buat email dan password untuk login.
 */
class EmployeeRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'employees' => $this->unclaimedEmployees(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Login memakai ID karyawan, jadi tidak perlu email
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'employee_id.required' => 'Pilih nama Anda dari daftar.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = DB::transaction(function () use ($data) {
            // Kunci baris karyawan agar tidak bisa diklaim dua kali bersamaan
            $employee = Employee::whereKey($data['employee_id'])->lockForUpdate()->firstOrFail();

            if ($employee->user_id) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Nama ini sudah punya akun. Silakan login, atau hubungi HR.',
                ]);
            }
            if ($employee->status !== Employee::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Status karyawan ini tidak aktif. Hubungi HR.',
                ]);
            }
            $user = User::create([
                'name' => $employee->name,
                'email' => null,
                'password' => Hash::make($data['password']),
                'role' => User::ROLE_EMPLOYEE,
                'branch_id' => null,
            ]);
            $employee->update(['user_id' => $user->id]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute()))->with('status', 'Akun berhasil dibuat. Selamat datang!');
    }

    /** Karyawan aktif yang belum punya akun login. */
    private function unclaimedEmployees()
    {
        return Employee::with('company')
            ->whereNull('user_id')
            ->where('status', Employee::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();
    }
}
