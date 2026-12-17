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
use App\Notifications\StatusChangedNotification;
use App\Services\AccountProvisioner;
use App\Support\GobioRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EditorialRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_return_a_published_episode_to_revision(): void
    {
        Notification::fake();

        [$author, $story, $episode] = $this->publishedEpisode();
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);

        $this->actingAs($editor)
            ->get(route('console.editorial', ['status' => 'published', 'episode' => $episode->id]))
            ->assertOk()
            ->assertSee('Kembalikan ke revisi', false);

        $this->actingAs($editor)
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'revision',
                'note' => 'Perbaiki data tahun di paragraf kedua.',
            ])
            ->assertRedirect(route('console.editorial', ['status' => 'revision', 'episode' => $episode->id]));

        $episode->refresh();

        $this->assertSame(EpisodeStatus::Revision, $episode->status);
        $this->assertNull($episode->published_at);
        $this->assertSame('Perbaiki data tahun di paragraf kedua.', $episode->editor_note);

        $this->get(route('stories.read', [$story, 1]))
            ->assertNotFound();

        $this->actingAs($author)
            ->put(route('studio.episodes.update', $episode), [
                'story_id' => $story->id,
                'number' => 1,
                'title' => 'Bab yang sudah diperbaiki',
                'body' => '<p>Naskah revisi dari penulis.</p>',
                'access' => 'free',
            ])
            ->assertRedirect();

        $this->assertSame('Bab yang sudah diperbaiki', $episode->fresh()->title);
        $this->assertStringContainsString('Naskah revisi dari penulis.', $episode->fresh()->body);

        Notification::assertSentTo($author, StatusChangedNotification::class, function (StatusChangedNotification $notification): bool {
            return $notification->title === 'Episode dikembalikan ke revisi'
                && str_contains($notification->body, 'diturunkan dari terbit');
        });
    }

    public function test_admin_can_return_a_published_episode_to_revision(): void
    {
        [, , $episode] = $this->publishedEpisode();
        $admin = $this->staff(GobioRoles::ADMIN, ['manage-editorial']);

        $this->actingAs($admin)
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'revision',
                'note' => 'Perlu update data.',
            ])
            ->assertRedirect();

        $this->assertSame(EpisodeStatus::Revision, $episode->fresh()->status);
    }

    public function test_returning_published_episode_to_revision_requires_a_note(): void
    {
        [, , $episode] = $this->publishedEpisode();
        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);

        $this->actingAs($editor)
            ->from(route('console.editorial', ['status' => 'published', 'episode' => $episode->id]))
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'revision',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('note');

        $this->assertSame(EpisodeStatus::Published, $episode->fresh()->status);
    }

    public function test_writer_cannot_return_a_published_episode_to_revision(): void
    {
        [$author, , $episode] = $this->publishedEpisode();

        $this->actingAs($author)
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'revision',
                'note' => 'Saya ubah sendiri.',
            ])
            ->assertForbidden();

        $this->assertSame(EpisodeStatus::Published, $episode->fresh()->status);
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
     * @return array{0: User, 1: Story, 2: Episode}
     */
    private function publishedEpisode(): array
    {
        $author = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($author);

        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Revisi',
            'slug' => 'kanal-revisi-'.uniqid(),
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create([
            'name' => 'Biografi',
            'slug' => 'biografi-revisi-'.uniqid(),
        ]);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Revisi',
            'slug' => 'serial-revisi-'.uniqid(),
            'synopsis' => 'Sinopsis uji revisi.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'published',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ]);
        $episode = Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Bab terbit',
            'body' => 'Naskah yang sudah terbit.',
            'access' => 'free',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 5,
        ]);

        return [$author, $story, $episode];
    }
}
