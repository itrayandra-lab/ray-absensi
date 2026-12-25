<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Nilai assessment milik karyawan yang sedang login (read-only). */
class AssessmentController extends Controller
{
    public function index(Request $request): View
    {
        $employee = $request->user()->employee;

        return view('assessments.index', [
            'assessments' => $employee
                ? $employee->assessments()->latest('assessed_at')->latest('id')->get()
                : collect(),
        ]);
    }

    public function show(Request $request, Assessment $assessment): View
    {
        // Hanya assessment milik karyawan yang sedang login
        abort_unless($request->user()->employee?->id === $assessment->employee_id, 404);

        return view('assessments.show', ['assessment' => $assessment]);
    }
}
