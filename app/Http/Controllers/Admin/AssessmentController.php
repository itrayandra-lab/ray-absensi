<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Employee;
use App\Services\AssessmentImportService;
use App\Support\ListQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = ListQuery::search(
            Assessment::with(['employee', 'creator'])->latest('assessed_at')->latest('id'),
            $request,
            ['title', 'link', 'employee.name', 'employee.employee_code']
        );

        return view('admin.assessments.index', [
            'assessments' => ListQuery::paginate($query, $request),
        ]);
    }

    public function import(): View
    {
        return view('admin.assessments.import');
    }

    public function template()
    {
        $path = AssessmentImportService::writeTemplate(
            storage_path('app/imports/template-assessment.xlsx')
        );

        return response()->download($path, 'template-assessment.xlsx');
    }

    /** Langkah 1: file diunggah & dianalisis untuk preview, belum ada yang ditulis. */
    public function preview(Request $request, AssessmentImportService $service): View
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $directory = storage_path('app/imports/previews');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $filename = \Illuminate\Support\Str::uuid().'.'.$request->file('file')->getClientOriginalExtension();
        $path = $request->file('file')->move($directory, $filename)->getPathname();

        $title = ($data['title'] ?? null) ?: AssessmentImportService::DEFAULT_TITLE;
        session([
            'assessment_preview_path' => $path,
            'assessment_preview_title' => $title,
            'assessment_preview_name' => $request->file('file')->getClientOriginalName(),
        ]);

        return view('admin.assessments.preview', [
            'preview' => $service->analyze($path),
            'title' => $title,
        ]);
    }

    /** Langkah 2: impor file yang sudah di-preview, wajib centang konfirmasi. */
    public function storeImport(Request $request, AssessmentImportService $service): RedirectResponse
    {
        $request->validate([
            'confirm' => ['required', 'accepted'],
        ], ['confirm.accepted' => 'Centang dulu pernyataan bahwa data sudah benar sebelum import.']);

        $path = session('assessment_preview_path');
        if (! $path || ! is_file($path)) {
            return redirect()->route('admin.assessments.import')->with('error', 'Preview tidak ditemukan atau sudah kedaluwarsa. Upload file lagi.');
        }

        $report = $service->run($path, true, $request->user()->id, session('assessment_preview_title') ?: AssessmentImportService::DEFAULT_TITLE);

        session()->forget(['assessment_preview_path', 'assessment_preview_title', 'assessment_preview_name']);

        return redirect()->route('admin.assessments.index')
            ->with('status', "Impor selesai: {$report['imported']} baru, {$report['updated']} diperbarui, {$report['skipped']} terlewat.")
            ->with('warnings', $report['warnings']);
    }

    public function create(): View
    {
        return view('admin.assessments.form', [
            'assessment' => new Assessment(['assessed_at' => now()->toDateString()]),
            'employees' => $this->employees(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Assessment::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.assessments.index')->with('status', 'Nilai assessment ditambahkan.');
    }

    public function edit(Assessment $assessment): View
    {
        return view('admin.assessments.form', [
            'assessment' => $assessment,
            'employees' => $this->employees(),
        ]);
    }

    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        $assessment->update($this->validated($request));

        return redirect()->route('admin.assessments.index')->with('status', 'Nilai assessment diperbarui.');
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        $assessment->delete();

        return redirect()->route('admin.assessments.index')->with('status', 'Nilai assessment dihapus.');
    }

    private function employees()
    {
        return Employee::orderBy('name')->get(['id', 'employee_code', 'name']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'title' => ['required', 'string', 'max:255'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'link' => ['nullable', 'url', 'max:2048'],
            'assessed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
