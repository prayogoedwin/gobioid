<?php

namespace Tests\Feature\Gobio;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\GobioRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_assign_super_admin(): void
    {
        $manageUsers = Permission::query()->create(['name' => 'manage-users']);
        $ownerRole = Role::query()->create(['name' => GobioRoles::OWNER]);
        $superRole = Role::query()->create(['name' => GobioRoles::SUPER_ADMIN]);
        Role::query()->create(['name' => GobioRoles::UMUM]);
        $ownerRole->permissions()->sync([$manageUsers->id]);

        $owner = User::factory()->create();
        $owner->roles()->sync([$ownerRole->id]);

        $member = User::factory()->create();
        $member->roles()->sync([Role::query()->where('name', GobioRoles::UMUM)->first()->id]);

        $this->actingAs($owner)
            ->put(route('console.members.update', $member), [
                'name' => $member->name,
                'email' => $member->email,
                'role' => GobioRoles::SUPER_ADMIN,
            ])
            ->assertSessionHasErrors('role');

        $this->assertTrue($member->fresh()->hasRole(GobioRoles::UMUM));
        $this->assertFalse($member->fresh()->hasRole(GobioRoles::SUPER_ADMIN));
        $this->assertTrue($superRole->exists());
    }

    public function test_editor_cannot_open_the_admin_console_finance_page(): void
    {
        $editor = Role::query()->create(['name' => GobioRoles::EDITOR]);
        Permission::query()->create(['name' => 'manage-finance']);
        $user = User::factory()->create();
        $user->roles()->sync([$editor->id]);

        $this->actingAs($user)->get(route('console.payments'))->assertForbidden();
    }

    public function test_super_admin_and_owner_see_user_role_permission_menus(): void
    {
        $super = $this->staff(GobioRoles::SUPER_ADMIN, ['manage-users', 'view-roles', 'view-permissions']);
        $owner = $this->staff(GobioRoles::OWNER, ['manage-users', 'view-roles', 'view-permissions']);
        Role::query()->firstOrCreate(['name' => GobioRoles::SUPER_ADMIN]);

        $this->actingAs($super)
            ->get(route('console.members'))
            ->assertOk()
            ->assertSee(route('roles.index'), false)
            ->assertSee(route('permissions.index'), false)
            ->assertSee('Super Admin');

        $this->actingAs($owner)
            ->get(route('console.members'))
            ->assertOk()
            ->assertSee(route('roles.index'), false)
            ->assertSee(route('permissions.index'), false)
            ->assertDontSee('Super Admin');
    }

    public function test_admin_does_not_see_role_and_permission_menus(): void
    {
        $admin = $this->staff(GobioRoles::ADMIN, ['manage-users']);

        $this->actingAs($admin)
            ->get(route('console.members'))
            ->assertOk()
            ->assertDontSee(route('roles.index'), false)
            ->assertDontSee(route('permissions.index'), false);
    }

    public function test_owner_cannot_see_or_create_the_super_admin_role(): void
    {
        $owner = $this->staff(GobioRoles::OWNER, ['view-roles', 'show-roles', 'create-roles']);
        $superRole = Role::query()->firstOrCreate(['name' => GobioRoles::SUPER_ADMIN]);
        Role::query()->firstOrCreate(['name' => GobioRoles::OWNER]);

        $this->actingAs($owner)
            ->get(route('roles.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 25,
                'search' => ['value' => '', 'regex' => 'false'],
                'order' => [['column' => 0, 'dir' => 'asc']],
                'columns' => [
                    ['data' => 'label', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                    ['data' => 'permissions_count', 'name' => 'permissions_count', 'searchable' => 'false', 'orderable' => 'true', 'search' => ['value' => '']],
                    ['data' => 'users_count', 'name' => 'users_count', 'searchable' => 'false', 'orderable' => 'true', 'search' => ['value' => '']],
                    ['data' => 'actions', 'name' => 'actions', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '']],
                ],
            ]))
            ->assertOk()
            ->assertJsonMissing(['name' => GobioRoles::SUPER_ADMIN]);

        $this->actingAs($owner)
            ->get(route('roles.show', $superRole))
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('roles.store'), ['name' => GobioRoles::SUPER_ADMIN])
            ->assertSessionHasErrors('name');
    }

    /**
     * @param  list<string>  $permissions
     */
    private function staff(string $roleName, array $permissions): User
    {
        $role = Role::query()->firstOrCreate(['name' => $roleName]);
        $ids = collect($permissions)->map(
            fn (string $name): int => Permission::query()->firstOrCreate(['name' => $name])->id
        );
        $role->permissions()->sync($ids);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }
}
