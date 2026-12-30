<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Position;
use App\Models\ProfileChangeRequest;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Karyawan mengajukan perubahan data diri, identitas, atau kepegawaian; HR menyetujui atau menolak. */
class ProfileChangeController extends Controller
{
    private const DATE_FIELDS = ['birth_date', 'bpjs_ketenagakerjaan_date', 'bpjs_kesehatan_date', 'join_date'];

    /** Aturan validasi per field (dipakai semua bagian). */
    private const RULES = [
        'gender' => ['nullable', 'in:Laki-Laki,Perempuan'],
        'birth_date' => ['nullable', 'date'],
        'place_of_birth' => ['nullable', 'string', 'max:100'],
        'religion' => ['nullable', 'string', 'max:30'],
        'email' => ['nullable', 'email', 'max:255'],
        'phone' => ['nullable', 'string', 'max:30'],
        'additional_phone' => ['nullable', 'string', 'max:30'],
        'citizen_address' => ['nullable', 'string', 'max:1000'],
        'residential_address' => ['nullable', 'string', 'max:1000'],
        'postal_code' => ['nullable', 'string', 'max:10'],
        'nik' => ['nullable', 'string', 'max:20'],
        'npwp' => ['nullable', 'string', 'max:30'],
        'bank_name' => ['nullable', 'string', 'max:100'],
        'bank_account' => ['nullable', 'string', 'max:30'],
        'bank_account_holder' => ['nullable', 'string', 'max:150'],
        'bpjs_ketenagakerjaan' => ['nullable', 'string', 'max:30'],
        'bpjs_ketenagakerjaan_date' => ['nullable', 'date'],
        'bpjs_kesehatan' => ['nullable', 'string', 'max:30'],
        'bpjs_kesehatan_date' => ['nullable', 'date'],
        'division_id' => ['nullable', 'exists:divisions,id'],
        'position_id' => ['nullable', 'exists:positions,id'],
        'join_date' => ['nullable', 'date'],
    ];

    public function editPersonal(Request $request): View|RedirectResponse
    {
        return $this->form($request, ProfileChangeRequest::SECTION_PERSONAL);
    }

    public function editIdentity(Request $request): View|RedirectResponse
    {
        return $this->form($request, ProfileChangeRequest::SECTION_IDENTITY);
    }

    public function editEmployee(Request $request): View|RedirectResponse
    {
        return $this->form($request, ProfileChangeRequest::SECTION_EMPLOYEE);
    }

    public function updatePersonal(Request $request): RedirectResponse
    {
        return $this->submit($request, ProfileChangeRequest::SECTION_PERSONAL);
    }

    public function updateIdentity(Request $request): RedirectResponse
    {
        return $this->submit($request, ProfileChangeRequest::SECTION_IDENTITY);
    }

    public function updateEmployee(Request $request): RedirectResponse
    {
        return $this->submit($request, ProfileChangeRequest::SECTION_EMPLOYEE);
    }

    /** Daftar pengajuan perubahan data (HR): tabel dengan pencarian, filter status/bagian, dan pagination. */
    public function index(Request $request): View
    {
        $canSensitive = $request->user()->can('employees.sensitive');
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'all'], true)
            ? $request->query('status') : 'pending';
        $section = in_array($request->query('section'), array_keys(ProfileChangeRequest::FIELDS), true)
            ? $request->query('section') : '';

        $scoped = fn () => ProfileChangeRequest::query()
            ->when($section, fn ($q) => $q->where('section', $section));

        $statusCounts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach (array_keys($statusCounts) as $s) {
            $statusCounts[$s] = $scoped()->where('status', $s)->count();
        }
        $statusCounts['all'] = array_sum($statusCounts);

        $query = $scoped()
            ->with(['employee.branch', 'requester', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            // Yang paling lama menunggu didahulukan; status lain menampilkan yang terbaru
            ->when($status === 'pending',
                fn ($q) => $q->oldest()->orderBy('id'),
                fn ($q) => $q->latest()->orderByDesc('id'));
        $query = ListQuery::search($query, $request, ['employee.name', 'employee.employee_code', 'requester.name']);

        $items = ListQuery::paginate($query, $request)->through(function (ProfileChangeRequest $r) use ($canSensitive) {
            $fields = ProfileChangeRequest::FIELDS[$r->section] ?? [];
            $rows = [];
            foreach ($r->changes ?? [] as $field => $new) {
                $hidden = in_array($field, ProfileChangeRequest::SENSITIVE, true) && ! $canSensitive;
                $old = $r->employee->{$field};
                $rows[] = [
                    $fields[$field] ?? $field,
                    $hidden ? '•••• (perlu izin)' : $this->display($field, $old),
                    $hidden ? '•••• (perlu izin)' : $this->display($field, $new),
                ];
            }

            return [
                'model' => $r,
                'rows' => $rows,
                'locked' => $r->hasSensitiveChanges() && ! $canSensitive,
            ];
        });

        return view('admin.profile-changes.index', [
            'items' => $items,
            'status' => $status,
            'section' => $section,
            'statusCounts' => $statusCounts,
            'sections' => ProfileChangeRequest::FIELDS,
        ]);
    }

    public function approve(Request $request, ProfileChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($changeRequest->status === ProfileChangeRequest::STATUS_PENDING, 409);
        abort_if($changeRequest->hasSensitiveChanges() && ! $request->user()->can('employees.sensitive'), 403);

        DB::transaction(function () use ($request, $changeRequest) {
            $changeRequest->employee->update($changeRequest->changes);
            $changeRequest->update([
                'status' => ProfileChangeRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('status', 'Perubahan data '.$changeRequest->employee->name.' disetujui.');
    }

    public function reject(Request $request, ProfileChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless($changeRequest->status === ProfileChangeRequest::STATUS_PENDING, 409);
        abort_if($changeRequest->hasSensitiveChanges() && ! $request->user()->can('employees.sensitive'), 403);

        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        $changeRequest->update([
            'status' => ProfileChangeRequest::STATUS_REJECTED,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        return back()->with('status', 'Pengajuan perubahan ditolak.');
    }

    /** Nilai untuk ditampilkan: tanggal diformat, id divisi/jabatan diganti nama. */
    private function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('d M Y');
        }
        if (in_array($field, self::DATE_FIELDS, true)) {
            return Carbon::parse($value)->translatedFormat('d M Y');
        }

        return match ($field) {
            'division_id' => Division::find($value)?->name ?? '-',
            'position_id' => Position::find($value)?->name ?? '-',
            default => (string) $value,
        };
    }

    /** Input form untuk satu bagian: [nama, label, tipe, opsi]. */
    private function fieldsFor(string $section): array
    {
        $options = [
            'gender' => ['Laki-Laki' => 'Laki-Laki', 'Perempuan' => 'Perempuan'],
            'division_id' => Division::orderBy('name')->pluck('name', 'id')->all(),
            'position_id' => Position::orderBy('name')->pluck('name', 'id')->all(),
        ];

        return collect(ProfileChangeRequest::FIELDS[$section])
            ->map(function (string $label, string $name) use ($options) {
                $type = match (true) {
                    isset($options[$name]) => 'select',
                    in_array($name, self::DATE_FIELDS, true) => 'date',
                    $name === 'email' => 'email',
                    default => 'text',
                };

                return [$name, $label, $type, $options[$name] ?? []];
            })
            ->values()
            ->all();
    }

    private function form(Request $request, string $section): View|RedirectResponse
    {
        $employee = $request->user()->employee;
        if (! $employee) {
            return redirect()->route('profile.edit')->with('error', 'Akun ini belum terhubung ke data karyawan. Hubungi HR.');
        }

        return view('profile.change', [
            'employee' => $employee,
            'section' => $section,
            'fields' => $this->fieldsFor($section),
            'pending' => ProfileChangeRequest::where('employee_id', $employee->id)->where('section', $section)->pending()->first(),
        ]);
    }

    private function submit(Request $request, string $section): RedirectResponse
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $fields = array_keys(ProfileChangeRequest::FIELDS[$section]);
        $data = $request->validate(array_intersect_key(self::RULES, array_flip($fields)));

        if (ProfileChangeRequest::where('employee_id', $employee->id)->where('section', $section)->pending()->exists()) {
            return back()->with('error', 'Masih ada pengajuan yang menunggu persetujuan HR. Tunggu sampai diproses.');
        }

        // Hanya field yang benar-benar berubah yang diajukan
        $changes = [];
        foreach ($fields as $field) {
            $new = $data[$field] ?? null;
            $new = $new === '' ? null : $new;
            if (in_array($field, self::DATE_FIELDS, true) && $new) {
                $new = date('Y-m-d', strtotime($new));
            }

            $old = $employee->{$field};
            if ($old instanceof \DateTimeInterface) {
                $old = $old->format('Y-m-d');
            }

            if ((string) $old !== (string) $new) {
                $changes[$field] = $new;
            }
        }

        if (! $changes) {
            return back()->with('error', 'Tidak ada data yang berubah.');
        }

        ProfileChangeRequest::create([
            'employee_id' => $employee->id,
            'requested_by' => $request->user()->id,
            'section' => $section,
            'changes' => $changes,
            'status' => ProfileChangeRequest::STATUS_PENDING,
        ]);

        $route = match ($section) {
            ProfileChangeRequest::SECTION_PERSONAL => 'profile.personal',
            ProfileChangeRequest::SECTION_IDENTITY => 'profile.identity',
            default => 'profile.employee',
        };

        return redirect()->route($route)->with('status', 'Perubahan dikirim. Data akan berubah setelah disetujui HR.');
    }
}
