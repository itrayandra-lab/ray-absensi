<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Membuat atau mencocokkan user Humora dari profil SSO Raycorp (Just-In-Time provisioning).
 *
 * Pencocokan: claim "sub" dulu, lalu email. User baru diberi role karyawan dan dihubungkan
 * ke data karyawan dengan email yang sama (kalau ada dan belum punya akun).
 */
class SsoUserProvisioner
{
    /** @param array{sub?: string, email: string, name?: string} $profile */
    public function provision(array $profile): User
    {
        $email = mb_strtolower(trim($profile['email']));
        $sub = $profile['sub'] ?? null;

        // Urutan: ID SSO, email akun, lalu akun karyawan dengan email yang sama. Akun karyawan hanya dipakai
        // kalau belum punya email sendiri (akun lama yang login pakai ID karyawan); yang sudah punya email tidak diambil alih.
        $user = ($sub ? User::where('sso_sub', $sub)->first() : null)
            ?? User::whereRaw('LOWER(email) = ?', [$email])->first()
            ?? Employee::whereRaw('LOWER(email) = ?', [$email])
                ->whereHas('user', fn ($q) => $q->whereNull('email'))->first()?->user
            ?? new User();

        $user->fill([
            'name' => $profile['name'] ?? $user->name ?? Str::before($email, '@'),
            'email' => $email,
        ]);
        $user->sso_sub = $sub ?? $user->sso_sub;
        $user->email_verified_at = $user->email_verified_at ?? now();

        if (! $user->exists) {
            // Akun SSO tidak memakai password lokal; diisi acak agar kolom tidak kosong
            $user->password = Str::random(40);
        }
        $user->save();

        if (! $user->hasAnyRole(User::ROLE_PRIORITY)) {
            $user->assignRole(User::ROLE_EMPLOYEE);
        }
        $user->syncLegacyRoleColumn();

        if (! $user->employee) {
            Employee::whereNull('user_id')
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first()
                ?->update(['user_id' => $user->id]);
        }

        return $user->fresh();
    }
}
