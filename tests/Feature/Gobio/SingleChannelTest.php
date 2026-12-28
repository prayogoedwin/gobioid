<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Story;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Wallet;
use App\Services\AccountProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleChannelTest extends TestCase
{
    use RefreshDatabase;

    public function test_writer_can_create_only_one_channel(): void
    {
        $writer = $this->writer('Sari Pena');
        $payload = ['name' => 'Kanal Pertama', 'bio' => '', 'color' => '#8A5A2B'];

        $this->actingAs($writer)
            ->post(route('studio.channels.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($writer)
            ->post(route('studio.channels.store'), ['name' => 'Kanal Kedua'] + $payload)
            ->assertSessionHasErrors('name');

        $this->assertSame(['Kanal Pertama'], $writer->channels()->pluck('name')->all());
    }

    public function test_extra_channel_is_kept_but_cannot_be_edited_or_receive_new_stories(): void
    {
        $writer = $this->writer('Sari Pena');
        $first = $this->channel($writer, 'Kanal Utama');
        $extra = $this->channel($writer, 'Kanal Lama');
        $oldStory = $this->premiumStory($extra, 'Serial Lama');

        $this->actingAs($writer)
            ->get(route('studio.channels'))
            ->assertOk()
            ->assertSee('Kanal lama (dibatasi)')
            ->assertSee(route('studio.channels.update', $first), false)
            ->assertDontSee(route('studio.channels.update', $extra), false);

        $this->actingAs($writer)
            ->put(route('studio.channels.update', $extra), [
                'name' => 'Diubah', 'bio' => '', 'color' => '#8A5A2B', 'status' => 'draft',
            ])
            ->assertSessionHasErrors('name');
        $this->assertSame('Kanal Lama', $extra->fresh()->name);

        $payload = [
            'title' => 'Serial Baru',
            'synopsis' => 'Sinopsis.',
            'channel_id' => $extra->id,
            'category_id' => $oldStory->category_id,
            'price' => 0,
            'free_episode_count' => 1,
            'cover_type' => 'gradient',
        ];

        $this->actingAs($writer)
            ->post(route('studio.stories.store'), $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame($first->id, Story::query()->where('title', 'Serial Baru')->value('channel_id'));

        $this->actingAs($writer)
            ->put(route('studio.stories.update', $oldStory), ['title' => 'Serial Lama Revisi', 'status' => 'published'] + $payload)
            ->assertSessionHasNoErrors();
        $this->assertSame($extra->id, $oldStory->fresh()->channel_id);
    }

    public function test_one_subscription_unlocks_every_story_of_the_writer_only(): void
    {
        $writer = $this->writer('Sari Pena');
        $first = $this->channel($writer, 'Kanal Utama');
        $extra = $this->channel($writer, 'Kanal Lama');
        $mainStory = $this->premiumStory($first, 'Serial Utama');
        $oldStory = $this->premiumStory($extra, 'Serial Lama');
        $otherStory = $this->premiumStory($this->channel($this->writer('Budi Lain'), 'Kanal Budi'), 'Serial Budi');

        $reader = User::factory()->create();
        Wallet::query()->create(['user_id' => $reader->id, 'balance' => 30000]);

        $this->actingAs($reader)
            ->get(route('checkout.channel', $extra))
            ->assertRedirect(route('checkout.channel', $first));

        $this->actingAs($reader)
            ->post(route('checkout.channel.store', $extra))
            ->assertRedirect(route('channels.show', $first));

        $this->assertSame(0, $reader->wallet()->first()->balance);
        $this->assertSame($first->id, Subscription::query()->sole()->channel_id);

        foreach ([$mainStory, $oldStory] as $story) {
            $this->actingAs($reader)->get(route('stories.read', [$story, 1]))->assertOk()->assertSee('RAHASIA '.$story->title);
        }

        $this->actingAs($reader)->get(route('stories.read', [$otherStory, 1]))->assertOk()->assertDontSee('RAHASIA Serial Budi');
    }

    public function test_subscription_bought_on_an_extra_channel_still_counts_and_is_extended(): void
    {
        $writer = $this->writer('Sari Pena');
        $first = $this->channel($writer, 'Kanal Utama');
        $extra = $this->channel($writer, 'Kanal Lama');
        $mainStory = $this->premiumStory($first, 'Serial Utama');
        $reader = User::factory()->create();
        Wallet::query()->create(['user_id' => $reader->id, 'balance' => 30000]);
        $existing = Subscription::query()->create([
            'user_id' => $reader->id,
            'channel_id' => $extra->id,
            'starts_at' => now()->subDays(20),
            'ends_at' => now()->addDays(10)->startOfSecond(),
            'amount' => 30000,
        ]);

        $this->actingAs($reader)->get(route('stories.read', [$mainStory, 1]))->assertOk()->assertSee('RAHASIA Serial Utama');

        $this->actingAs($reader)->post(route('checkout.channel.store', $first))->assertRedirect();

        $renewal = Subscription::query()->latest('id')->first();
        $this->assertTrue($renewal->ends_at->equalTo($existing->ends_at->copy()->addDays(30)));

        $this->get(route('channels.show', $first))->assertOk()->assertSee('1 pelanggan');
    }

    public function test_public_pages_show_one_card_per_writer_with_photo_or_initials(): void
    {
        $writer = $this->writer('Sari Pena');
        $writer->authorProfile->update(['photo_path' => 'penulis-foto/sari.jpg']);
        $first = $this->channel($writer, 'Kanal Utama');
        $extra = $this->channel($writer, 'Kanal Lama');
        $this->premiumStory($first, 'Serial Utama');
        $this->premiumStory($extra, 'Serial Lama');
        $this->channel($this->writer('Budi Lain'), 'Kanal Budi');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(asset('penulis-foto/sari.jpg'), false)
            ->assertSee('Kanal Kanal Utama')
            ->assertDontSee('Kanal Kanal Lama')
            ->assertSee('0 pelanggan · 2 serial')
            ->assertSee('>BL</div>', false);

        $this->get(route('channels.show', $extra))->assertRedirect(route('channels.show', $first));
        $this->get(route('channels.show', $first))->assertOk()->assertSee('Serial Utama')->assertSee('Serial Lama');
    }

    public function test_draft_first_channel_does_not_hide_a_published_extra_channel(): void
    {
        $writer = $this->writer('Sari Pena');
        $this->channel($writer, 'Kanal Draf', 'draft');
        $extra = $this->channel($writer, 'Kanal Lama');

        $this->get(route('channels.show', $extra))->assertOk()->assertSee('Kanal Lama');
    }

    private function writer(string $penName): User
    {
        $writer = User::factory()->create(['name' => $penName]);
        app(AccountProvisioner::class)->activateWriter($writer);
        $writer->authorProfile->update(['pen_name' => $penName]);

        return $writer;
    }

    private function channel(User $writer, string $name, string $status = 'published'): Channel
    {
        return Channel::query()->create([
            'user_id' => $writer->id,
            'name' => $name,
            'slug' => Channel::uniqueSlug($name),
            'status' => $status,
            'color' => '#8A5A2B',
        ]);
    }

    private function premiumStory(Channel $channel, string $title): Story
    {
        $category = Category::query()->firstOrCreate(['slug' => 'biografi'], ['name' => 'Biografi']);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => $title,
            'slug' => Story::uniqueSlug($title),
            'synopsis' => 'Sinopsis.',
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
            'body' => str_repeat('Kalimat pembuka yang aman. ', 40).'RAHASIA '.$title,
            'access' => 'premium',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 50,
        ]);

        return $story;
    }
}
