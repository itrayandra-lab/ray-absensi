<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Template jam kerja. Setiap hari bisa punya jam masuk dan pulang sendiri.
 * Dibuat sekali (mis. "Pabrik", "Marketing"), lalu dipilih oleh banyak karyawan.
 */
class WorkSchedule extends Model
{
    public const DAY_NAMES = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];

    public const DAY_LONG = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $fillable = ['name', 'late_tolerance_minutes'];

    protected function casts(): array
    {
        return [
            'late_tolerance_minutes' => 'integer',
        ];
    }

    public function days(): HasMany
    {
        return $this->hasMany(WorkScheduleDay::class)->orderBy('day_of_week');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** Aturan untuk satu hari ISO (1 = Senin ... 7 = Minggu), null jika libur. */
    public function dayRule(int $isoDay): ?WorkScheduleDay
    {
        return $this->days->firstWhere('day_of_week', $isoDay);
    }

    public function isWorkDay(int $isoDay): bool
    {
        return $this->dayRule($isoDay) !== null;
    }

    /** Buat template dengan jam yang sama untuk beberapa hari (dipakai di seeder dan test). */
    public static function withDays(array $attributes, array $days, string $start, string $end): self
    {
        $schedule = self::create($attributes);
        $schedule->syncDays(array_fill_keys($days, ['start' => $start, 'end' => $end]));

        return $schedule->load('days');
    }

    /**
     * Simpan jam per hari. $rules = [1 => ['start' => '08:00', 'end' => '17:00'], ...].
     * Hari yang tidak ada di $rules dianggap libur.
     */
    public function syncDays(array $rules): void
    {
        $this->days()->delete();
        foreach ($rules as $day => $hours) {
            $this->days()->create([
                'day_of_week' => (int) $day,
                'start_time' => $hours['start'],
                'end_time' => $hours['end'],
            ]);
        }
        $this->unsetRelation('days');
    }

    /**
     * Ringkasan untuk tampilan, mis. "Sen–Kam 08:00–17:00 · Jum 08:00–16:30".
     * Hari berurutan dengan jam sama digabung.
     */
    public function summary(): string
    {
        $groups = [];
        foreach ($this->days->sortBy('day_of_week') as $day) {
            $hours = substr($day->start_time, 0, 5).'–'.substr($day->end_time, 0, 5);
            $last = end($groups);
            if ($last && $last['hours'] === $hours && $last['to'] === $day->day_of_week - 1) {
                $groups[count($groups) - 1]['to'] = $day->day_of_week;
            } else {
                $groups[] = ['from' => $day->day_of_week, 'to' => $day->day_of_week, 'hours' => $hours];
            }
        }

        return collect($groups)->map(function ($g) {
            $label = $g['from'] === $g['to']
                ? self::DAY_NAMES[$g['from']]
                : self::DAY_NAMES[$g['from']].'–'.self::DAY_NAMES[$g['to']];

            return $label.' '.$g['hours'];
        })->implode(' · ') ?: 'Belum ada hari kerja';
    }
}
