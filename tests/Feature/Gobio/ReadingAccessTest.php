<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Story;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AccountProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_premium_episode_body_is_not_sent_until_the_story_is_purchased(): void
    {
        $secret = 'FRASE-RAHASIA-PREMIUM';
        $story = $this->story($secret);

        $this->get(route('stories.read', [$story, 1]))
            ->assertOk()
            ->assertSee('Episode gratis');

        $this->get(route('stories.read', [$story, 2]))
            ->assertOk()
            ->assertDontSee($secret);

        $reader = User::factory()->create();
        Wallet::query()->create(['user_id' => $reader->id, 'balance' => 15000]);

        $this->actingAs($reader)
            ->post(route('checkout.story.store', $story))
            ->assertRedirect(route('stories.show', $story));

        $this->actingAs($reader)
            ->get(route('stories.read', [$story, 2]))
            ->assertOk()
            ->assertSee($secret);

        $this->assertSame(0, $reader->wallet()->first()->balance);
    }

    public function test_free_story_unlocks_every_episode(): void
    {
        $story = $this->story('ISI-EPISODE-DUA');
        $story->update(['price' => 0]);

        $this->get(route('stories.read', [$story, 2]))->assertOk()->assertSee('ISI-EPISODE-DUA');
        $this->get(route('stories.show', $story))
            ->assertOk()
            ->assertSee('<b class="text-ink-800">2</b> gratis', false)
            ->assertDontSee('TERKUNCI');
    }

    public function test_story_page_counts_only_episodes_that_are_actually_free(): void
    {
        $story = $this->story('ISI-EPISODE-DUA');

        $this->get(route('stories.show', $story))
            ->assertSee('<b class="text-ink-800">1</b> gratis', false)
            ->assertSee('TERKUNCI');

        $story->update(['free_episode_count' => 8]);

        $this->get(route('stories.show', $story))
            ->assertSee('<b class="text-ink-800">2</b> gratis', false)
            ->assertDontSee('TERKUNCI');
    }

    public function test_writer_sees_labelled_free_episode_setting(): void
    {
        $story = $this->story('ISI-EPISODE-DUA');
        $writer = $story->channel->user;
        app(AccountProvisioner::class)->activateWriter($writer);

        $this->actingAs($writer)->get(route('studio.stories'))->assertOk()->assertSee('Jumlah episode gratis');
        $this->actingAs($writer)->get(route('studio.episodes'))->assertOk()->assertSee('Ikuti pengaturan serial');
    }

    private function story(string $secret): Story
    {
        $author = User::factory()->create();
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi']);
        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Uji',
            'slug' => 'kanal-uji',
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $story = Story::query()->create([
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

        Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Episode gratis',
            'body' => 'Ini episode yang boleh dibaca siapa saja.',
            'access' => 'free',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 8,
        ]);

        Episode::query()->create([
            'story_id' => $story->id,
            'number' => 2,
            'title' => 'Episode terkunci',
            'body' => str_repeat('Kalimat pembuka yang aman. ', 40).$secret,
            'access' => 'premium',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 50,
        ]);

        return $story;
    }
}
