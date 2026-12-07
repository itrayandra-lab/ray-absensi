<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'max:255'],
        ], [], ['email' => 'ID karyawan atau email']);

        $input = trim((string) $request->input('email'));

        // Cari akun dari ID karyawan atau email. Link reset selalu dikirim ke email yang tersimpan di akun.
        $user = filter_var($input, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $input)->first()
            : User::whereHas('employee', fn ($q) => $q->where('employee_code', $input))->first();

        if (! $user) {
            return back()->withInput()->withErrors(['email' => 'ID karyawan atau email tidak ditemukan.']);
        }
        if (! $user->email) {
            return back()->withInput()->withErrors(['email' => 'Akun ini belum punya email. Hubungi HR untuk mengisi email Anda.']);
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', 'Link reset password sudah dikirim ke email akun Anda.')
                    : back()->withInput()->withErrors(['email' => __($status)]);
    }
}
