<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Story;
use App\Models\User;
use App\Services\AccountProvisioner;
use App\Support\GobioRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_writer_can_submit_to_a_chosen_editor(): void
    {
        [$writer, $episode] = $this->draftEpisode();
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);
        $other = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);

        $this->actingAs($writer)
            ->post(route('studio.episodes.submit', $episode), [
                'tanggung_jawab' => '1',
                'editor_id' => $editor->id,
            ])
            ->assertRedirect();

        $this->assertSame($editor->id, $episode->fresh()->editor_id);

        $this->actingAs($editor)
            ->get(route('console.editorial', ['status' => 'submitted', 'episode' => $episode->id]))
            ->assertOk()
            ->assertSee($episode->title);

        $this->actingAs($other)
            ->get(route('console.editorial', ['status' => 'submitted', 'episode' => $episode->id]))
            ->assertForbidden();
    }

    public function test_unassigned_manuscript_can_be_claimed_by_another_editor(): void
    {
        [, $episode] = $this->draftEpisode();
        $episode->update(['status' => EpisodeStatus::Submitted]);
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);

        $this->actingAs($editor)
            ->get(route('console.editorial', ['status' => 'submitted']))
            ->assertOk()
            ->assertSee($episode->title);

        $this->actingAs($editor)
            ->post(route('console.editorial.claim', $episode))
            ->assertRedirect();

        $this->assertSame($editor->id, $episode->fresh()->editor_id);
    }

    public function test_editor_can_revise_manuscript_then_approve_and_public_page_shows_editor_name(): void
    {
        [, $story, $episode] = $this->draftEpisode(true);
        $episode->update(['status' => EpisodeStatus::Submitted]);
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);
        $editor->forceFill(['name' => 'Editor Raka'])->save();

        $this->actingAs($editor)
            ->put(route('console.editorial.update', $episode), [
                'title' => 'Bab disunting',
                'body' => '<p>Naskah setelah disunting editor.</p><ul><li>Poin satu</li></ul>',
            ])
            ->assertRedirect();

        $this->assertSame('Bab disunting', $episode->fresh()->title);
        $this->assertStringContainsString('<ul>', $episode->fresh()->body);

        $this->actingAs($editor)
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'approve',
                'publish' => 'now',
            ])
            ->assertRedirect();

        $this->assertSame(EpisodeStatus::Published, $episode->fresh()->status);
        $this->assertSame($editor->id, $episode->fresh()->editor_id);

        $this->get(route('stories.read', [$story, 1]))
            ->assertOk()
            ->assertSee('Editor Editor Raka')
            ->assertSee('Poin satu')
            ->assertSee('list-style:disc', false);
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

    /**
     * @return array{0: User, 1: Story, 2: Episode}|array{0: User, 1: Episode}
     */
    private function draftEpisode(bool $publishedStory = false): array
    {
        $author = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($author);

        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Editor',
            'slug' => 'kanal-editor-'.uniqid(),
            'status' => $publishedStory ? 'published' : 'draft',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create([
            'name' => 'Biografi',
            'slug' => 'biografi-editor-'.uniqid(),
        ]);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Editor',
            'slug' => 'serial-editor-'.uniqid(),
            'synopsis' => 'Sinopsis uji editor.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => $publishedStory ? 'published' : 'draft',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ]);
        $episode = Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Bab draf',
            'body' => '<p>Naskah awal.</p>',
            'access' => 'free',
            'status' => EpisodeStatus::Draft,
            'word_count' => 2,
        ]);

        return $publishedStory ? [$author, $story, $episode] : [$author, $episode];
    }
}
