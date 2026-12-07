<?php

namespace App\Support\Students;

use Illuminate\Http\Request;

final class StudentAccess
{
    public static function id(Request $request): int
    {
        $user = $request->user('web');
        abort_unless($user?->account_status === 'active' && $user->roles()->where('slug', 'student')->exists(), 403);

        return $user->id;
    }
}
