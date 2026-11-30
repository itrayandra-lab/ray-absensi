<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Cabang yang boleh dilihat user: null jika punya akses semua cabang (permission data.all_branches),
     * selain itu cabang user sendiri.
     */
    protected function branchScope(Request $request): ?int
    {
        $user = $request->user();

        if ($user->hasAllBranchAccess()) {
            return null;
        }

        // User tanpa cabang dan tanpa akses semua cabang tidak boleh melihat data apa pun
        abort_if(! $user->branch_id, 403, 'Akun Anda belum memiliki cabang. Hubungi HR atau super admin.');

        return $user->branch_id;
    }
}
