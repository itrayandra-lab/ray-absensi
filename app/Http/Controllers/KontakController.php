<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Direktori kontak: hanya nama, telepon, dan email karyawan aktif. Data lain tidak ditampilkan ke orang lain. */
class KontakController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $employees = Employee::query()
            ->where('status', Employee::STATUS_ACTIVE)
            ->when($q !== '', fn ($query) => $query->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->paginate(30, ['name', 'phone', 'email'])
            ->withQueryString();

        return view('kontak.index', compact('employees', 'q'));
    }
}
