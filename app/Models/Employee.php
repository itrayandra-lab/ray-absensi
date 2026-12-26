<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;

/**
 * Karyawan. Identitas dikelola di sistem ini.
 *
 * Cabang absen diatur per karyawan (employee_branch_access). Cabang utama dipakai untuk libur dan rekap.
 */
class Employee extends Model
{
    public const STATUS_ACTIVE = 'Active';

    protected $fillable = [
        'employee_code', 'name', 'company_id', 'division_id', 'email', 'phone', 'status', 'join_date', 'birth_date',
        'gender', 'place_of_birth', 'religion', 'additional_phone', 'citizen_address', 'residential_address', 'postal_code', 'nik', 'npwp', 'bank_name', 'bank_account', 'bank_account_holder',
        'bpjs_ketenagakerjaan', 'bpjs_ketenagakerjaan_date', 'bpjs_kesehatan', 'bpjs_kesehatan_date', 'contract_end_date',
        'user_id', 'branch_id', 'work_schedule_id', 'position_id', 'bebas_lokasi',
    ];

    protected function casts(): array
    {
        return [
            'join_date' => 'date',
            'birth_date' => 'date',
            'bpjs_ketenagakerjaan_date' => 'date',
            'bpjs_kesehatan_date' => 'date',
            'contract_end_date' => 'date',
            // Data sensitif disimpan terenkripsi
            'nik' => 'encrypted',
            'npwp' => 'encrypted',
            'bank_account' => 'encrypted',
            'bpjs_ketenagakerjaan' => 'encrypted',
            'bpjs_kesehatan' => 'encrypted',
            'bebas_lokasi' => 'boolean',
        ];
    }

    /**
     * Field terenkripsi yang ciphertext-nya tidak bisa didekripsi dengan APP_KEY
     * saat ini (mis. data impor dari lingkungan lain) dianggap kosong, bukan error 500.
     * Nilai aslinya tetap utuh di database dan bisa dibaca lagi setelah APP_KEY dikembalikan.
     */
    public function getAttribute($key)
    {
        try {
            return parent::getAttribute($key);
        } catch (DecryptException) {
            if (in_array($key, ['nik', 'npwp', 'bank_account', 'bpjs_ketenagakerjaan', 'bpjs_kesehatan'], true)) {
                Log::warning('Data karyawan terenkripsi tidak bisa didekripsi (APP_KEY tidak cocok?)', [
                    'employee_id' => $this->getAttributeValueOf('id'),
                    'field' => $key,
                ]);

                return null;
            }

            throw new \RuntimeException("Gagal mendekripsi atribut {$key}.");
        }
    }

    private function getAttributeValueOf(string $key): mixed
    {
        return $this->attributes[$key] ?? null;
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

    /** Karyawan di bawahnya: pemegang jabatan yang berada di bawah jabatan karyawan ini (bertingkat). */
    public function subordinates(): Builder
    {
        return self::query()->whereIn('position_id', $this->position?->descendantIds() ?? [])->where('status', self::STATUS_ACTIVE);
    }

    public function worklogs(): HasMany
    {
        return $this->hasMany(Worklog::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    /** Cabang tempat karyawan boleh absen, diatur per karyawan di form karyawan. */
    public function permittedBranches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'employee_branch_access')->orderBy('name');
    }

    /** Cabang tempat karyawan boleh absen. Cabang utama ikut dihitung meski belum dipilih. */
    public function allowedBranches(): Collection
    {
        $branches = $this->permittedBranches()->get();
        if ($this->branch && ! $branches->contains('id', $this->branch_id)) {
            $branches->push($this->branch);
        }

        return $branches->sortBy('name')->values();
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

    /** Karyawan yang boleh absen di cabang tertentu (cabang utama atau cabang yang dipilih untuknya). */
    public function scopeInBranch(Builder $query, int $branchId): Builder
    {
        return $query->where(function (Builder $q) use ($branchId) {
            $q->where('branch_id', $branchId)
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
