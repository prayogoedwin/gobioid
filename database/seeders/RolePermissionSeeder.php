<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountProvisioner;
use App\Support\GobioRoles;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $legacy = [
            'view-users', 'show-users', 'create-users', 'edit-users', 'download-users', 'delete-users',
            'view-roles', 'show-roles', 'create-roles', 'edit-roles', 'download-roles', 'delete-roles',
            'view-permissions', 'show-permissions', 'create-permissions', 'edit-permissions', 'download-permissions', 'delete-permissions',
        ];

        $gobio = [
            'manage-mayar',
            'manage-mail',
            'manage-settings',
            'manage-finance',
            'manage-editorial',
            'manage-content',
            'manage-users',
        ];

        foreach ([...$legacy, ...$gobio] as $name) {
            Permission::query()->firstOrCreate(['name' => $name]);
        }

        $roles = [
            GobioRoles::SUPER_ADMIN => Permission::query()->pluck('id'),
            GobioRoles::OWNER => Permission::query()->whereIn('name', [
                'manage-settings', 'manage-finance', 'manage-editorial', 'manage-content', 'manage-users',
                ...$legacy,
            ])->pluck('id'),
            GobioRoles::ADMIN => Permission::query()->whereIn('name', [
                'manage-finance', 'manage-users', 'manage-content', 'manage-editorial',
            ])->pluck('id'),
            GobioRoles::EDITOR => Permission::query()->whereIn('name', [
                'manage-editorial', 'manage-content',
            ])->pluck('id'),
            GobioRoles::UMUM => collect(),
        ];

        $roleModels = [];

        foreach ($roles as $name => $permissionIds) {
            $role = Role::query()->firstOrCreate(['name' => $name]);
            $role->permissions()->sync($permissionIds);
            $roleModels[$name] = $role;
        }

        $this->account('Supar Mingaya', 'suparmingaya@gobio.id', GobioRoles::SUPER_ADMIN, $roleModels, 'superadmin@gobio.test');
        $this->account('Edwin', 'edwin@gobio.id', GobioRoles::OWNER, $roleModels);
        $this->account('Owner GOBIO', 'owner@gobio.id', GobioRoles::OWNER, $roleModels, 'owner@gobio.test');
        $this->account('Admin GOBIO', 'admin@gobio.id', GobioRoles::ADMIN, $roleModels, 'admin@gobio.test');
        $this->account('Editor GOBIO', 'editor@gobio.id', GobioRoles::EDITOR, $roleModels, 'editor@gobio.test');
        $this->account('Pembaca GOBIO', 'pembaca@gobio.id', GobioRoles::UMUM, $roleModels, 'pembaca@gobio.test');
    }

    /**
     * @param  array<string, Role>  $roleModels
     */
    private function account(string $name, string $email, string $role, array $roleModels, ?string $previousEmail = null): void
    {
        if ($previousEmail !== null) {
            User::query()->where('email', $previousEmail)->update(['email' => $email]);
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if ($user->name !== $name) {
            $user->name = $name;
            $user->save();
        }

        app(AccountProvisioner::class)->provision($user);
        $user->roles()->sync([$roleModels[$role]->id]);
    }
}
