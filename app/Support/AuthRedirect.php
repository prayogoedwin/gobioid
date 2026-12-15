<?php

namespace App\Support;

use App\Models\User;

final class AuthRedirect
{
    public static function afterLogin(User $user): string
    {
        if ($user->isWriter()) {
            return route('studio.dashboard', absolute: false);
        }

        if ($user->isStaff()) {
            return route('console.dashboard', absolute: false);
        }

        return route('home', absolute: false);
    }
}
