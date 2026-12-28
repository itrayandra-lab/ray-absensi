<?php

namespace App\Models;

use Database\Factories\UserFactory;
use DevKandil\NotiFire\Traits\HasFcm;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasFcm, Notifiable, HasRoles;

    /**
     * Nama role bawaan (sama dengan nama role di spatie). Kolom `role` hanya cerminan
     * untuk data lama. Pengecekan akses memakai permission, bukan kolom ini.
     */
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_HR = 'hr';
    public const ROLE_BRANCH_ADMIN = 'branch_admin';
    public const ROLE_EMPLOYEE = 'employee';

    /** Urutan prioritas untuk memilih cerminan kolom `role`. */
    public const ROLE_PRIORITY = [self::ROLE_SUPER_ADMIN, self::ROLE_HR, self::ROLE_BRANCH_ADMIN, self::ROLE_EMPLOYEE];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'branch_id',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /** Punya akses ke area admin (dicek lewat permission, bukan nama role). */
    public function isAdmin(): bool
    {
        return $this->can('admin.access');
    }

    /** Boleh melihat dan mengelola data semua cabang. */
    public function hasAllBranchAccess(): bool
    {
        return $this->can('data.all_branches');
    }

    /** Mengisi kolom `role` lama dengan role tertinggi, agar data lama tetap terbaca. */
    public function syncLegacyRoleColumn(): void
    {
        $name = collect(self::ROLE_PRIORITY)->first(fn ($r) => $this->hasRole($r));
        $this->forceFill(['role' => $name ?? self::ROLE_EMPLOYEE])->saveQuietly();
    }

    protected static function booted(): void
    {
        // User baru yang dibuat dengan kolom role (jalur lama) langsung diberi role spatie-nya
        static::created(function (User $user) {
            if ($user->role && \Spatie\Permission\Models\Role::where('name', $user->role)->exists()) {
                $user->assignRole($user->role);
            }
        });
    }

    /** Email reset password memakai teks Bahasa Indonesia. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /**
     * Halaman awal setelah login (Home) untuk semua user.
     */
    public function homeRoute(): string
    {
        // Semua user masuk ke Home. Dashboard admin dibuka dari menu Profil (izin dashboard.view).
        return 'home';
    }
}
