<?php

namespace Tests\Feature\Gobio;

use App\Models\Category;
use App\Models\Channel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Story;
use App\Models\User;
use App\Support\GobioRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_admin_and_super_admin_see_category_edit_and_delete(): void
    {
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);

        foreach ([GobioRoles::SUPER_ADMIN, GobioRoles::OWNER, GobioRoles::ADMIN] as $role) {
            $this->actingAs($this->staff($role, ['manage-content']))
                ->get(route('console.content'))
                ->assertOk()
                ->assertSee('Edit')
                ->assertSee('Hapus')
                ->assertSee(route('console.categories.update', $category), false)
                ->assertSee(route('console.categories.destroy', $category), false);
        }
    }

    public function test_editor_can_open_content_without_category_edit_or_delete(): void
    {
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-content']);

        $this->actingAs($editor)
            ->get(route('console.content'))
            ->assertOk()
            ->assertSee('Biografi')
            ->assertDontSee(route('console.categories.update', $category), false)
            ->assertDontSee(route('console.categories.destroy', $category), false);
    }

    public function test_admin_can_rename_a_category(): void
    {
        $admin = $this->staff(GobioRoles::ADMIN, ['manage-content']);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);

        $this->actingAs($admin)
            ->from(route('console.content'))
            ->put(route('console.categories.update', $category), ['name' => 'Sejarah'])
            ->assertRedirect(route('console.content'))
            ->assertSessionHas('status', 'Kategori diperbarui.');

        $category->refresh();
        $this->assertSame('Sejarah', $category->name);
        $this->assertSame('sejarah', $category->slug);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'Ubah kategori',
            'subject_id' => $category->id,
        ]);
    }

    public function test_owner_can_delete_an_unused_category(): void
    {
        $owner = $this->staff(GobioRoles::OWNER, ['manage-content']);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);

        $this->actingAs($owner)
            ->from(route('console.content'))
            ->delete(route('console.categories.destroy', $category))
            ->assertRedirect(route('console.content'))
            ->assertSessionHas('status', 'Kategori dihapus.');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $admin = $this->staff(GobioRoles::ADMIN, ['manage-content']);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);
        $this->storyInCategory($category);

        $this->actingAs($admin)
            ->from(route('console.content'))
            ->delete(route('console.categories.destroy', $category))
            ->assertRedirect(route('console.content'))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Biografi']);
    }

    public function test_editor_cannot_update_or_delete_a_category(): void
    {
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-content']);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);

        $this->actingAs($editor)
            ->put(route('console.categories.update', $category), ['name' => 'Sejarah'])
            ->assertForbidden();

        $this->actingAs($editor)
            ->delete(route('console.categories.destroy', $category))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Biografi']);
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

    private function storyInCategory(Category $category): Story
    {
        $author = User::factory()->create();
        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Uji',
            'slug' => 'kanal-uji',
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);

        return Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Uji',
            'slug' => 'serial-uji',
            'synopsis' => 'Sinopsis uji.',
            'price' => 15000,
            'free_episode_count' => 1,
            'status' => 'published',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#111111',
        ]);
    }
}
