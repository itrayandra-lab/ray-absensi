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
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'employee_id.required' => 'Pilih nama Anda dari daftar.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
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
            // Jika HR sudah mencatat email untuk karyawan ini, email login harus sama
            if ($employee->email && strcasecmp(trim($employee->email), trim($data['email'])) !== 0) {
                throw ValidationException::withMessages([
                    'email' => 'Gunakan email yang didaftarkan HR untuk karyawan ini.',
                ]);
            }

            $user = User::create([
                'name' => $employee->name,
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => User::ROLE_EMPLOYEE,
                'branch_id' => $employee->branch_id,
            ]);
            $employee->update(['user_id' => $user->id]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('status', 'Akun berhasil dibuat. Selamat datang!');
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
