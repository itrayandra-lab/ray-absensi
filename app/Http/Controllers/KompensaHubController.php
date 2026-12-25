<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/** Hub menu Kompensa (slip gaji, pinjaman, potongan rutin) untuk karyawan. */
class KompensaHubController extends Controller
{
    public function index(): View
    {
        return view('kompensa.index');
    }
}
