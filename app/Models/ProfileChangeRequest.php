<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan perubahan data pribadi atau data karyawan oleh karyawan; berlaku setelah disetujui HR. */
class ProfileChangeRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const SECTION_PERSONAL = 'pribadi';
    public const SECTION_IDENTITY = 'identitas';
    public const SECTION_EMPLOYEE = 'karyawan';

    /** Nama field yang bisa diajukan per bagian, beserta labelnya. */
    public const FIELDS = [
        self::SECTION_PERSONAL => [
            'gender' => 'Jenis kelamin',
            'birth_date' => 'Tanggal lahir',
            'place_of_birth' => 'Tempat lahir',
            'religion' => 'Agama',
            'citizen_address' => 'Alamat KTP',
            'residential_address' => 'Alamat domisili',
            'postal_code' => 'Kode pos',
            'email' => 'Email kontak',
            'phone' => 'Telepon',
            'additional_phone' => 'Telepon tambahan',
        ],
        self::SECTION_IDENTITY => [
            'nik' => 'NIK',
            'npwp' => 'NPWP',
            'bank_name' => 'Nama bank',
            'bank_account' => 'Nomor rekening',
            'bank_account_holder' => 'Pemilik rekening',
            'bpjs_ketenagakerjaan' => 'No. BPJS Ketenagakerjaan',
            'bpjs_ketenagakerjaan_date' => 'Tanggal BPJS Ketenagakerjaan',
            'bpjs_kesehatan' => 'No. BPJS Kesehatan',
            'bpjs_kesehatan_date' => 'Tanggal BPJS Kesehatan',
        ],
        self::SECTION_EMPLOYEE => [
            'division_id' => 'Divisi',
            'position_id' => 'Jabatan',
            'join_date' => 'Tanggal masuk',
        ],
    ];

    /** Field sensitif: pengajuan dan persetujuannya butuh permission employees.sensitive. */
    public const SENSITIVE = [
        'nik', 'npwp', 'bank_name', 'bank_account', 'bank_account_holder',
        'bpjs_ketenagakerjaan', 'bpjs_ketenagakerjaan_date', 'bpjs_kesehatan', 'bpjs_kesehatan_date',
    ];

    protected $fillable = ['employee_id', 'requested_by', 'section', 'changes', 'status', 'reviewed_by', 'reviewed_at', 'review_note'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function hasSensitiveChanges(): bool
    {
        return (bool) array_intersect(array_keys($this->getAttribute('changes') ?? []), self::SENSITIVE);
    }
}
