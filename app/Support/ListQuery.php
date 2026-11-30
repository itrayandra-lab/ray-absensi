<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Pencarian, pilihan jumlah baris, dan pagination untuk tabel daftar.
 * Dipakai bersama oleh semua halaman admin yang punya tabel.
 *
 * Parameter query: q (cari), per_page (10, 25, 50, 100, 1000, all), page.
 */
class ListQuery
{
    /** Pilihan jumlah baris per halaman. 'all' ditandai dengan null. */
    public const PER_PAGE_OPTIONS = ['10', '25', '50', '100', '1000', 'all'];

    /** Jumlah baris per halaman, atau null jika 'all' (tampilkan semua). */
    public static function perPage(Request $request, int $default = 25): ?int
    {
        $value = (string) $request->query('per_page', (string) $default);

        if ($value === 'all') {
            return null;
        }

        return in_array($value, self::PER_PAGE_OPTIONS, true) ? (int) $value : $default;
    }

    /**
     * Cari teks di beberapa kolom. Kolom relasi ditulis 'relasi.kolom' (satu tingkat).
     *
     * @param  list<string>  $columns
     */
    public static function search(Builder $query, Request $request, array $columns): Builder
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '' || $columns === []) {
            return $query;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(function (Builder $w) use ($columns, $like) {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $field] = explode('.', $column, 2);
                    $w->orWhereHas($relation, fn (Builder $r) => $r->where($field, 'like', $like));
                } else {
                    $w->orWhere($column, 'like', $like);
                }
            }
        });
    }

    /** Pagination untuk query Eloquent. Mode 'all' memuat semua baris dalam satu halaman. */
    public static function paginate(Builder $query, Request $request, int $default = 25): LengthAwarePaginator
    {
        $perPage = self::perPage($request, $default);
        $total = (clone $query)->count();

        return $query->paginate($perPage ?? max($total, 1))->withQueryString();
    }

    /**
     * Pagination untuk data yang sudah berupa koleksi (misalnya hasil rekap).
     * Pencarian dilakukan pada kolom $searchKeys.
     *
     * @param  Collection<int, array<string, mixed>>|array<int, array<string, mixed>>  $items
     * @param  list<string>  $searchKeys
     */
    public static function paginateCollection(iterable $items, Request $request, array $searchKeys, int $default = 25): LengthAwarePaginator
    {
        $items = collect($items);

        $term = mb_strtolower(trim((string) $request->query('q', '')));
        if ($term !== '' && $searchKeys !== []) {
            $items = $items->filter(function ($row) use ($term, $searchKeys) {
                foreach ($searchKeys as $key) {
                    if (str_contains(mb_strtolower((string) ($row[$key] ?? '')), $term)) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        $perPage = self::perPage($request, $default);
        $total = $items->count();

        return (new LengthAwarePaginator(
            $items->forPage((int) $request->query('page', 1), $perPage ?? max($total, 1))->values(),
            $total,
            $perPage ?? max($total, 1),
            (int) $request->query('page', 1),
            ['path' => $request->url(), 'query' => $request->query()],
        ));
    }
}
