<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Support\GobioRoles;

class AccountProvisioner
{
    public function provision(User $user): void
    {
        $user->loadMissing('roles');

        if ($user->roles->isEmpty()) {
            $role = Role::query()->firstOrCreate(['name' => GobioRoles::UMUM]);
            $user->roles()->syncWithoutDetaching([$role->id]);
            $user->unsetRelation('roles');
        }

        $user->wallet()->firstOrCreate([], ['balance' => 0]);
        $user->authorProfile()->firstOrCreate([], ['pen_name' => $user->name]);
    }

    public function activateWriter(User $user): void
    {
        $this->provision($user);

        $profile = $user->authorProfile;

        if ($profile && $profile->activated_at === null) {
            $profile->activated_at = now();
            $profile->save();
            $user->unsetRelation('authorProfile');
        }
    }
}
