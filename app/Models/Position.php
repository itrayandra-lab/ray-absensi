<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jabatan, mis. Staf, Supervisor, Manajer. */
class Position extends Model
{
    protected $fillable = ['name', 'parent_id'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** Jabatan di atasnya (atasan langsung), mis. Head IT -> Direktur. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return list<int> id semua jabatan di bawahnya, bertingkat. */
    public function descendantIds(): array
    {
        $byParent = self::query()->whereNotNull('parent_id')->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [];
        $queue = [$this->id];
        while ($queue) {
            foreach ($byParent->get(array_shift($queue), []) as $child) {
                if (! in_array($child->id, $ids, true)) {
                    $ids[] = $child->id;
                    $queue[] = $child->id;
                }
            }
        }

        return $ids;
    }
}
