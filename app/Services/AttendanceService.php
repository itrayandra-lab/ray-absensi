<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceLock;
use App\Models\Branch;
use App\Models\BusinessTrip;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LocationEvent;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    /**
     * Tentukan lokasi absen: cabang terdekat yang berada dalam radius dari cabang yang diizinkan
     * (cabang utama + lokasi izin). Jika tidak ada yang dalam radius, pakai cabang utama dan tandai di luar radius.
     *
     * @return array{branch: Branch, distance: int, inRadius: bool}
     */
    public function resolveLocation(Employee $employee, float $lat, float $lng): array
    {
        $inside = [];
        $nearest = null;
        $candidates = $employee->allowedBranches()->merge(LocationEvent::branchesOn(now()))->unique('id');
        foreach ($candidates as $branch) {
            $distance = GeoService::distanceMeters($lat, $lng, $branch->latitude, $branch->longitude);
            if ($distance <= $branch->radius_meter) {
                $inside[] = ['branch' => $branch, 'distance' => $distance, 'inRadius' => true];
            }
            // Di luar radius, absen dicatat ke cabang terdekat yang diizinkan (bukan cabang pertama menurut urutan nama)
            if ($nearest === null || $distance < $nearest['distance']) {
                $nearest = ['branch' => $branch, 'distance' => $distance, 'inRadius' => false];
            }
        }

        if ($inside) {
            usort($inside, fn ($a, $b) => $a['distance'] <=> $b['distance']);

            return $inside[0];
        }

        if ($nearest === null) {
            // Seharusnya tidak terjadi karena karyawan yang belum punya cabang tidak bisa absen
            throw ValidationException::withMessages(['check_in' => 'Cabang absen Anda belum diatur. Hubungi HR.']);
        }

        return $nearest;
    }

    /** Dinas yang disetujui dan mencakup tanggal ini. */
    public function activeTrip(Employee $employee, Carbon $date): ?BusinessTrip
    {
        return BusinessTrip::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString())
            ->first();
    }

    /**
     * Work On karyawan. Absen di luar radius, di luar hari kerja, atau di hari libur tetap dicatat
     * dengan flag dan masuk antrean persetujuan HR. Selama dinas yang disetujui, radius tidak dibatasi.
     */
    public function checkIn(Employee $employee, float $lat, float $lng, string $photoPath): Attendance
    {
        $now = now();
        $today = $now->toDateString();
        AttendanceLock::ensureOpen($now);

        $existing = Attendance::where('employee_id', $employee->id)->whereDate('work_date', $today)->first();
        if ($existing && $existing->check_in_at) {
            throw ValidationException::withMessages(['check_in' => 'Anda sudah Work On hari ini.']);
        }

        $location = $this->resolveLocation($employee, $lat, $lng);
        $branch = $location['branch'];
        $schedule = $employee->workSchedule;
        $trip = $this->activeTrip($employee, $now);
        $rule = $schedule->dayRule($now->dayOfWeekIso);

        $this->assertInsideRadius($employee, $location, $trip, 'check_in');

        $reasons = [];
        if (! $rule && ! $trip) {
            $reasons[] = 'hari ini bukan hari kerja sesuai jadwal';
        }
        $holidayName = $this->holidayName($now, $employee->homeBranch()?->id);
        if ($holidayName && ! $trip) {
            $reasons[] = "hari libur ({$holidayName})";
        }

        $status = Attendance::STATUS_ON_TIME;
        if ($trip) {
            $status = Attendance::STATUS_DINAS;
        } elseif ($rule) {
            $lateAfter = Carbon::parse($today.' '.$rule->start_time)->addMinutes($schedule->late_tolerance_minutes);
            $status = $now->gt($lateAfter) ? Attendance::STATUS_LATE : Attendance::STATUS_ON_TIME;
        }

        $attendance = $existing ?? new Attendance([
            'employee_id' => $employee->id,
            'work_date' => $today,
        ]);

        $attendance->fill([
            'branch_id' => $branch->id,
            'check_in_at' => $now,
            'check_in_latitude' => $lat,
            'check_in_longitude' => $lng,
            'check_in_distance_m' => $location['distance'],
            'check_in_photo_path' => $photoPath,
            'status' => $status,
            'flag_out_of_radius' => false,
            'approval_status' => $reasons ? Attendance::APPROVAL_PENDING : Attendance::APPROVAL_AUTO,
            'approval_note' => $reasons ? 'Perlu persetujuan: '.implode('; ', $reasons) : ($trip ? 'Dinas: '.$trip->destination : null),
        ]);
        $attendance->save();

        return $attendance;
    }

    public function checkOut(Employee $employee, float $lat, float $lng, string $photoPath): Attendance
    {
        $now = now();
        AttendanceLock::ensureOpen($now);
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('work_date', $now->toDateString())
            ->first();

        if ($attendance?->check_out_at) {
            throw ValidationException::withMessages(['check_out' => 'Anda sudah Work Off hari ini.']);
        }

        $location = $this->resolveLocation($employee, $lat, $lng);
        $trip = $this->activeTrip($employee, $now);
        $this->assertInsideRadius($employee, $location, $trip, 'check_out');

        // Lupa Work On: Work Off tetap dicatat. Work On diajukan lewat pengajuan absen, lalu menunggu HR.
        $attendance ??= new Attendance(['employee_id' => $employee->id, 'work_date' => $now->toDateString()]);
        $attendance->branch_id ??= $location['branch']->id;
        if (! $attendance->check_in_at) {
            $attendance->approval_status = Attendance::APPROVAL_PENDING;
            $attendance->approval_note = 'Work On belum tercatat. Ajukan jam masuk lewat pengajuan absen.';
        }

        $attendance->fill([
            'check_out_at' => $now,
            'check_out_latitude' => $lat,
            'check_out_longitude' => $lng,
            'check_out_distance_m' => $location['distance'],
            'check_out_photo_path' => $photoPath,
            'flag_missing_checkout' => false,
        ]);

        $attendance->save();

        return $attendance;
    }

    /**
     * Cek lokasi sebelum foto, tanpa menyimpan absen. Aturannya sama dengan saat absen disimpan.
     *
     * @return array{ok: bool, alasan?: string, branch?: string, distance?: int}
     */
    public function verifyLocation(Employee $employee, float $lat, float $lng): array
    {
        try {
            $location = $this->resolveLocation($employee, $lat, $lng);
        } catch (ValidationException $e) {
            return ['ok' => false, 'alasan' => 'Lokasi tidak ditemukan. Cabang absen Anda belum diatur, hubungi HR.'];
        }

        $branch = $location['branch'];
        if ($location['inRadius'] || $this->activeTrip($employee, now()) || $employee->bebas_lokasi) {
            return ['ok' => true, 'branch' => $branch->name, 'distance' => $location['distance']];
        }

        return [
            'ok' => false,
            'alasan' => "Anda berada di luar radius {$branch->name} ({$location['distance']} m, batas {$branch->radius_meter} m).",
            'branch' => $branch->name,
            'distance' => $location['distance'],
        ];
    }

    /**
     * Absen hanya boleh di dalam radius cabang. Dikecualikan: dinas yang disetujui,
     * dan karyawan dengan "bebas lokasi" (mobile).
     */
    private function assertInsideRadius(Employee $employee, array $location, ?BusinessTrip $trip, string $key): void
    {
        if ($location['inRadius'] || $trip || $employee->bebas_lokasi) {
            return;
        }

        $branch = $location['branch'];
        throw ValidationException::withMessages([$key => "Anda di luar radius {$branch->name} ({$location['distance']} m, batas {$branch->radius_meter} m). Absen hanya bisa dilakukan di lokasi kerja yang ditentukan."]);
    }

    private function holidayName(Carbon $date, ?int $branchId): ?string
    {
        return Holiday::whereDate('date', $date->toDateString())
            ->forBranch($branchId)
            ->value('name');
    }
}
