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

    /** Super admin melihat semua cabang (null); branch admin dibatasi ke cabangnya. */
    protected function branchScope(Request $request): ?int
    {
        $user = $request->user();

        if ($user->role === User::ROLE_SUPER_ADMIN) {
            return null;
        }

        // Admin cabang tanpa cabang tidak boleh melihat semua data
        abort_if($user->role === User::ROLE_BRANCH_ADMIN && ! $user->branch_id, 403, 'Akun admin cabang Anda belum memiliki cabang. Hubungi super admin.');

        return $user->branch_id;
    }
}
