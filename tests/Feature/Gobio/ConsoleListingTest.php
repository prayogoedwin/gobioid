<?php

namespace Tests\Feature\Gobio;

use App\Models\Category;
use App\Models\Channel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Story;
use App\Models\User;
use App\Support\GobioRoles;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ConsoleListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_datatable_searches_server_side(): void
    {
        [$admin] = $this->adminWithUsers();

        $match = User::factory()->create(['name' => 'Sari Pencari Unik', 'email' => 'sari-unik@gobio.test']);
        $match->roles()->sync([Role::query()->where('name', GobioRoles::UMUM)->value('id')]);

        $this->actingAs($admin)
            ->get(route('console.members'))
            ->assertOk()
            ->assertSee('members-table')
            ->assertSee('Aksi');

        $this->actingAs($admin)
            ->get(route('console.members.data', $this->dataTableQuery('Sari Pencari Unik')))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertSee('Sari Pencari Unik', false);
    }

    public function test_admin_can_suspend_but_cannot_delete_a_super_admin(): void
    {
        [$admin, $member] = $this->adminWithUsers();
        $superRole = Role::query()->firstOrCreate(['name' => GobioRoles::SUPER_ADMIN]);
        $super = User::factory()->create();
        $super->roles()->sync([$superRole->id]);

        $this->actingAs($admin)
            ->post(route('console.members.suspend', $member))
            ->assertRedirect();

        $this->assertTrue($member->fresh()->is_suspended);

        $this->actingAs($admin)
            ->delete(route('console.members.destroy', $super))
            ->assertForbidden();
    }

    public function test_admin_can_resend_verification_email_to_an_unverified_member(): void
    {
        Notification::fake();

        [$admin] = $this->adminWithUsers();
        $member = User::factory()->unverified()->create();
        $member->roles()->sync([Role::query()->where('name', GobioRoles::UMUM)->value('id')]);

        $this->actingAs($admin)
            ->get(route('console.members.data', $this->dataTableQuery($member->email)))
            ->assertOk()
            ->assertSee('Belum verifikasi', false)
            ->assertSee('Kirim ulang', false);

        $this->actingAs($admin)
            ->from(route('console.members'))
            ->post(route('console.members.verify.send', $member))
            ->assertRedirect(route('console.members'))
            ->assertSessionHas('status');

        $this->assertFalse($member->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($member, VerifyEmail::class);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'Kirim ulang verifikasi email',
            'subject_id' => $member->id,
        ]);
    }

    public function test_content_datatables_return_json_without_ajax_header(): void
    {
        $admin = $this->staffWithPermission('manage-content');
        $author = User::factory()->create(['name' => 'Raka Uji Konten']);
        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal DataTables',
            'slug' => 'kanal-datatables',
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi-dt']);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial DataTables',
            'slug' => 'serial-datatables',
            'synopsis' => 'Sinopsis uji.',
            'price' => 15000,
            'free_episode_count' => 1,
            'status' => 'published',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#111111',
        ]);

        $this->actingAs($admin)
            ->get(route('console.content'))
            ->assertOk()
            ->assertSee('channels-table')
            ->assertSee('stories-table')
            ->assertDontSee('source: \'channels\'', false);

        $channels = $this->actingAs($admin)
            ->get(route('console.content.channels', $this->contentTableQuery('name', 'Kanal DataTables')))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->json();

        $this->assertStringContainsString('Kanal DataTables', $channels['data'][0]['name_label']);
        $this->assertStringContainsString(route('channels.show', $channel, false), $channels['data'][0]['name_label']);
        $this->assertStringContainsString('Lihat', $channels['data'][0]['actions']);
        $this->assertSame('Raka Uji Konten', $channels['data'][0]['author']);

        $stories = $this->actingAs($admin)
            ->get(route('console.content.stories', $this->contentTableQuery('title', 'Serial DataTables')))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->json();

        $this->assertStringContainsString('Serial DataTables', $stories['data'][0]['title_label']);
        $this->assertStringContainsString(route('stories.show', $story, false), $stories['data'][0]['title_label']);
        $this->assertStringContainsString('Lihat', $stories['data'][0]['actions']);
        $this->assertSame('Kanal DataTables', $stories['data'][0]['channel_name']);
    }

    public function test_owner_and_admin_can_open_content_catalog(): void
    {
        $owner = $this->staff(GobioRoles::OWNER, ['manage-content', 'manage-users']);
        $admin = $this->staff(GobioRoles::ADMIN, ['manage-content', 'manage-users']);

        $this->actingAs($owner)
            ->get(route('console.content'))
            ->assertOk()
            ->assertSee('Kanal & Serial');

        $this->actingAs($admin)
            ->get(route('console.dashboard'))
            ->assertOk()
            ->assertSee('Kanal & Serial')
            ->assertSee(route('console.content'), false);

        $this->actingAs($admin)
            ->get(route('console.content'))
            ->assertOk();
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
        $role->permissions()->syncWithoutDetaching($ids);

        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function staffWithPermission(string $permission): User
    {
        $permissionModel = Permission::query()->firstOrCreate(['name' => $permission]);
        $adminRole = Role::query()->firstOrCreate(['name' => GobioRoles::ADMIN]);
        $adminRole->permissions()->syncWithoutDetaching([$permissionModel->id]);

        $admin = User::factory()->create();
        $admin->roles()->sync([$adminRole->id]);

        return $admin;
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function adminWithUsers(): array
    {
        $permission = Permission::query()->create(['name' => 'manage-users']);
        $adminRole = Role::query()->create(['name' => GobioRoles::ADMIN]);
        Role::query()->create(['name' => GobioRoles::UMUM]);
        $adminRole->permissions()->sync([$permission->id]);

        $admin = User::factory()->create();
        $admin->roles()->sync([$adminRole->id]);

        User::factory()->count(12)->create()->each(function (User $user): void {
            $user->roles()->sync([Role::query()->where('name', GobioRoles::UMUM)->value('id')]);
        });

        $member = User::factory()->create();
        $member->roles()->sync([Role::query()->where('name', GobioRoles::UMUM)->value('id')]);

        return [$admin, $member];
    }

    /**
     * @return array<string, mixed>
     */
    private function contentTableQuery(string $column, string $search = ''): array
    {
        return [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => $search, 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => 'desc']],
            'columns' => [
                ['data' => $column, 'name' => $column, 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'extra', 'name' => 'extra', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '']],
                ['data' => 'status', 'name' => 'status', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'actions', 'name' => 'actions', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '']],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTableQuery(string $search = ''): array
    {
        return [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'search' => ['value' => $search, 'regex' => 'false'],
            'order' => [['column' => 4, 'dir' => 'desc']],
            'columns' => [
                ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'email_label', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'role_label', 'name' => 'roles.name', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '']],
                ['data' => 'status_label', 'name' => 'is_suspended', 'searchable' => 'false', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'joined', 'name' => 'created_at', 'searchable' => 'false', 'orderable' => 'true', 'search' => ['value' => '']],
                ['data' => 'actions', 'name' => 'actions', 'searchable' => 'false', 'orderable' => 'false', 'search' => ['value' => '']],
            ],
        ];
    }
}
