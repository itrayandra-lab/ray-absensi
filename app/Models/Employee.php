<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Karyawan. Identitas (NIK, nama, perusahaan, divisi, kontak) dikelola di sistem ini.
 * Cabang absen, template jam kerja, dan jabatan diatur setelah karyawan didaftarkan ke absensi.
 */
class Employee extends Model
{
    public const STATUS_ACTIVE = 'Active';

    protected $fillable = [
        'employee_code', 'name', 'company_id', 'division_id', 'email', 'phone', 'status', 'join_date',
        'user_id', 'branch_id', 'work_schedule_id', 'position_id',
    ];

    protected function casts(): array
    {
        return ['join_date' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /** Lokasi absen tambahan (boleh lintas perusahaan), di luar cabang utama. */
    public function permittedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'employee_branch_access');
    }

    /**
     * Semua cabang tempat karyawan boleh absen:
     * - cabang utama,
     * - cabang yang menerima perusahaan karyawan (sesuai akses perusahaan),
     * - lokasi izin tambahan yang diatur manual.
     */
    public function allowedBranches(): Collection
    {
        $branches = $this->permittedBranches()->get();

        if ($this->company_id) {
            $branches = $branches->merge(
                Branch::whereHas('companies', fn ($q) => $q->where('companies.id', $this->company_id))->get()
            );
        }

        if ($this->branch) {
            $branches->push($this->branch);
        }

        return $branches->unique('id')->values();
    }

    /** Sudah diatur untuk absensi (punya cabang dan jam kerja). */
    public function isEnrolled(): bool
    {
        return $this->branch_id !== null && $this->work_schedule_id !== null;
    }

    public function getCompanyNameAttribute(): ?string
    {
        return $this->company?->nama;
    }

    public function getDivisionNameAttribute(): ?string
    {
        return $this->division?->name;
    }
}
