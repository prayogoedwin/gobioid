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

class CatalogVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_cta_opens_explore_and_filters_apply(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mulai Menjelajah')
            ->assertSee(route('explore', absolute: false), false);

        $this->get(route('explore'))
            ->assertOk()
            ->assertSee('Jelajah Cerita')
            ->assertSee('Terapkan');

        $category = Category::query()->create(['name' => 'Memoar', 'slug' => 'memoar']);

        $this->get(route('explore', ['kategori' => $category->slug, 'q' => 'langka']))
            ->assertOk()
            ->assertSee('0 serial ditemukan')
            ->assertSee('memoar', false);
    }

    public function test_approving_an_episode_publishes_the_draft_serial_and_channel_to_the_home(): void
    {
        $author = User::factory()->create(['name' => 'Sinta Penulis']);
        app(AccountProvisioner::class)->activateWriter($author);
        $author->authorProfile->update(['pen_name' => 'Sinta Penulis']);

        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi-home']);
        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Sinta',
            'slug' => 'kanal-sinta',
            'bio' => 'Kisah guru desa.',
            'status' => 'draft',
            'color' => '#8A5A2B',
        ]);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Jejak Guru Desa',
            'slug' => 'jejak-guru-desa',
            'synopsis' => 'Serial baru yang sudah di-post.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'draft',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#111111',
        ]);
        $episode = Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Bab pembuka',
            'body' => 'Isi naskah yang menunggu persetujuan editor.',
            'access' => 'free',
            'status' => EpisodeStatus::Submitted,
            'word_count' => 8,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Jejak Guru Desa')
            ->assertDontSee('Sinta Penulis');

        $editor = $this->staff(GobioRoles::EDITOR, ['manage-editorial']);

        $this->actingAs($editor)
            ->post(route('console.editorial.decide', $episode), [
                'decision' => 'approve',
                'publish' => 'now',
            ])
            ->assertRedirect();

        $this->assertSame(EpisodeStatus::Published, $episode->fresh()->status);
        $this->assertSame('published', $story->fresh()->status);
        $this->assertSame('published', $channel->fresh()->status);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Jejak Guru Desa')
            ->assertSee('Sinta Penulis');

        $this->get(route('explore'))
            ->assertOk()
            ->assertSee('Jejak Guru Desa');
    }

    public function test_writer_can_publish_a_serial_from_studio_and_the_channel_goes_live(): void
    {
        [$writer, $channel, $category, $story] = $this->writerWithDraftSerial();

        $this->actingAs($writer)
            ->get(route('studio.stories'))
            ->assertOk()
            ->assertSee('Draf')
            ->assertSee('Warna atas')
            ->assertSee('Unggah gambar');

        $this->actingAs($writer)
            ->put(route('studio.stories.update', $story), [
                'title' => $story->title,
                'synopsis' => $story->synopsis,
                'channel_id' => $channel->id,
                'category_id' => $category->id,
                'price' => 0,
                'free_episode_count' => 1,
                'cover_type' => 'gradient',
                'cover_from' => '#8A5A2B',
                'cover_to' => '#2B1A0E',
                'status' => 'published',
            ])
            ->assertRedirect();

        $this->assertSame('published', $story->fresh()->status);
        $this->assertSame('published', $channel->fresh()->status);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($story->title);
    }

    /**
     * @return array{0: User, 1: Channel, 2: Category, 3: Story}
     */
    private function writerWithDraftSerial(): array
    {
        $writer = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($writer);

        $channel = Channel::query()->create([
            'user_id' => $writer->id,
            'name' => 'Kanal Studio',
            'slug' => 'kanal-studio',
            'status' => 'draft',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi-studio']);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Studio',
            'slug' => 'serial-studio',
            'synopsis' => 'Sinopsis serial studio.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'draft',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ]);

        return [$writer, $channel, $category, $story];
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
}
