<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Story;
use App\Models\StoryLike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoryLikeShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_can_like_and_unlike_a_story(): void
    {
        $story = $this->story();
        [$reader, $other] = User::factory()->count(2)->create();
        StoryLike::query()->create(['user_id' => $other->id, 'story_id' => $story->id]);

        $this->actingAs($reader)
            ->postJson(route('stories.like', $story))
            ->assertOk()
            ->assertExactJson(['liked' => true, 'count' => 2]);

        $this->get(route('stories.show', $story))->assertOk()->assertSee('aria-pressed="true"', false);

        $this->postJson(route('stories.like', $story))
            ->assertOk()
            ->assertExactJson(['liked' => false, 'count' => 1]);

        $this->get(route('stories.read', [$story, 1]))->assertOk()->assertSee('aria-pressed="false"', false);
    }

    public function test_like_works_without_javascript(): void
    {
        $story = $this->story();

        $this->actingAs(User::factory()->create())
            ->from(route('stories.show', $story))
            ->post(route('stories.like', $story))
            ->assertRedirect(route('stories.show', $story));

        $this->assertSame(1, $story->likes()->count());
    }

    public function test_guest_must_log_in_and_drafts_cannot_be_liked(): void
    {
        $story = $this->story();

        $this->post(route('stories.like', $story))->assertRedirect(route('login'));

        $story->update(['status' => 'draft']);
        $this->actingAs(User::factory()->create())->postJson(route('stories.like', $story))->assertNotFound();

        $this->assertSame(0, StoryLike::query()->count());
    }

    public function test_share_links_and_preview_do_not_leak_premium_text(): void
    {
        $story = $this->story();
        $url = route('stories.read', [$story, 1]);

        $this->get(route('stories.show', $story))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Serial &quot;Uji&quot;">', false)
            ->assertSee('<meta property="og:image" content="'.asset('images/gobio-share.png').'">', false);

        $this->get($url)
            ->assertOk()
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee(rawurlencode($url), false)
            ->assertSee('<meta property="og:url" content="'.$url.'">', false)
            ->assertSee('<meta property="og:description" content="Sinopsis uji.">', false)
            ->assertDontSee('RAHASIA-PREMIUM');
    }

    private function story(): Story
    {
        $channel = Channel::query()->create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Kanal Uji',
            'slug' => 'kanal-uji',
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi'])->id,
            'title' => 'Serial "Uji"',
            'slug' => 'serial-uji',
            'synopsis' => 'Sinopsis uji.',
            'price' => 15000,
            'free_episode_count' => 0,
            'status' => 'published',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#111111',
        ]);
        Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Episode terkunci',
            'body' => str_repeat('Kalimat pembuka yang aman. ', 40).'RAHASIA-PREMIUM',
            'access' => 'premium',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 50,
        ]);

        return $story;
    }
}
