<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengumuman untuk semua karyawan. Tampil di Home sejak waktu terbit sampai tanggal berakhirnya. */
class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'attachment_path', 'publish_at', 'pushed_at', 'expires_at', 'created_by'];

    protected function casts(): array
    {
        return ['publish_at' => 'datetime', 'pushed_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Pengumuman yang sudah terbit dan belum berakhir, terbaru di atas. */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('publish_at')
            ->orderByDesc('id');
    }

    public function isScheduled(): bool
    {
        return $this->publish_at !== null && $this->publish_at->isFuture();
    }
}
