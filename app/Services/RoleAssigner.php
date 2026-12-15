<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Support\GobioRoles;
use Illuminate\Validation\ValidationException;

class RoleAssigner
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  list<string>  $roleNames
     */
    public function sync(User $actor, User $target, array $roleNames): void
    {
        if (! $actor->canManage($target)) {
            abort(403, 'Anda tidak dapat mengubah akun ini.');
        }

        $roleNames = array_values(array_unique($roleNames));

        if ($roleNames === []) {
            $roleNames = [GobioRoles::UMUM];
        }

        foreach ($roleNames as $roleName) {
            if (! $actor->canAssignRole($roleName)) {
                throw ValidationException::withMessages([
                    'role' => 'Role tersebut di luar wewenang Anda.',
                ]);
            }
        }

        $removesSuperAdmin = $target->hasRole(GobioRoles::SUPER_ADMIN)
            && ! in_array(GobioRoles::SUPER_ADMIN, $roleNames, true);

        if ($removesSuperAdmin) {
            $remaining = User::query()
                ->whereKeyNot($target->id)
                ->whereHas('roles', fn ($query) => $query->where('name', GobioRoles::SUPER_ADMIN))
                ->count();

            if ($remaining < 1) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal satu Super Admin harus tersisa.',
                ]);
            }
        }

        $before = $target->roles->pluck('name')->join(', ');
        $ids = Role::query()->whereIn('name', $roleNames)->pluck('id');
        $target->roles()->sync($ids);
        $target->unsetRelation('roles');

        $this->audit->log(
            $actor,
            'Ubah role',
            User::class,
            $target->id,
            $before,
            implode(', ', $roleNames),
        );
    }
}
