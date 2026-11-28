<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Karyawan. Identitas dikelola di sistem ini.
 *
 * Cabang absen mengikuti perusahaan: karyawan boleh absen di setiap cabang yang menerima perusahaannya,
 * plus lokasi izin tambahan yang diatur manual. Cabang utama diambil otomatis dari cabang tersebut.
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

    /** Cabang utama manual (opsional). Jika kosong, cabang otomatis dari perusahaan. */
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

    /** Lokasi izin tambahan (diatur manual), boleh lintas perusahaan. */
    public function permittedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'employee_branch_access');
    }

    /** Cabang yang menerima perusahaan karyawan. */
    public function companyBranches(): Collection
    {
        if (! $this->company_id) {
            return new Collection();
        }

        return Branch::whereHas('companies', fn ($q) => $q->where('companies.id', $this->company_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * Semua cabang tempat karyawan boleh absen:
     * cabang utama manual, cabang yang menerima perusahaannya, dan lokasi izin tambahan.
     */
    public function allowedBranches(): Collection
    {
        $branches = new Collection();
        if ($this->branch) {
            $branches->push($this->branch);
        }
        $branches = $branches->merge($this->companyBranches());
        $branches = $branches->merge($this->permittedBranches()->get());

        return $branches->unique('id')->values();
    }

    /** Cabang utama: pilihan manual, atau cabang pertama yang boleh dipakai. */
    public function homeBranch(): ?Branch
    {
        return $this->branch ?? $this->allowedBranches()->first();
    }

    /** Sudah siap absen: punya jam kerja dan minimal satu cabang yang boleh dipakai. */
    public function isEnrolled(): bool
    {
        return $this->work_schedule_id !== null && $this->allowedBranches()->isNotEmpty();
    }

    /** Karyawan yang boleh diakses cabang tertentu (cabang utama, perusahaan terhubung, atau lokasi izin). */
    public function scopeInBranch(Builder $query, int $branchId): Builder
    {
        return $query->where(function (Builder $q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->orWhereHas('company.branches', fn ($b) => $b->where('branches.id', $branchId))
                ->orWhereHas('permittedBranches', fn ($b) => $b->where('branches.id', $branchId));
        });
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
