<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\ResponsibilityAcceptance;
use App\Models\Story;
use App\Models\User;
use App\Services\AccountProvisioner;
use App\Services\ResponsibilityAcceptanceRecorder;
use App\Support\AuthorResponsibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorResponsibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_requires_the_author_responsibility_checkbox(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Pernyataan tanggung jawab penulis')
            ->assertSee(AuthorResponsibility::statement(), false);

        $this->from(route('register'))
            ->post('/register', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('tanggung_jawab');

        $this->assertGuest();
        $this->assertSame(0, ResponsibilityAcceptance::query()->count());
    }

    public function test_registration_records_the_signed_statement(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'tanggung_jawab' => '1',
        ])->assertRedirect(route('verification.notice', absolute: false));

        $user = User::query()->where('email', 'test@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue(
            ResponsibilityAcceptance::query()
                ->where('user_id', $user->id)
                ->where('context', ResponsibilityAcceptanceRecorder::CONTEXT_ACCOUNT)
                ->where('statement_version', AuthorResponsibility::VERSION)
                ->where('statement', AuthorResponsibility::statement())
                ->exists()
        );
    }

    public function test_activating_a_writer_requires_and_records_the_checkbox(): void
    {
        $reader = User::factory()->create();
        app(AccountProvisioner::class)->provision($reader);

        $this->actingAs($reader)
            ->from(route('studio.dashboard'))
            ->post(route('studio.activate'))
            ->assertRedirect(route('studio.dashboard'))
            ->assertSessionHasErrors('tanggung_jawab');

        $this->assertFalse($reader->fresh()->isWriter());

        $this->actingAs($reader)
            ->post(route('studio.activate'), ['tanggung_jawab' => '1'])
            ->assertRedirect(route('studio.dashboard'));

        $this->assertTrue($reader->fresh()->isWriter());
        $this->assertTrue(
            ResponsibilityAcceptance::query()
                ->where('user_id', $reader->id)
                ->where('context', ResponsibilityAcceptanceRecorder::CONTEXT_WRITER)
                ->exists()
        );
    }

    public function test_submitting_an_episode_requires_a_fresh_checkbox_and_keeps_a_record(): void
    {
        [$writer, $episode] = $this->writerWithDraftEpisode();

        $this->actingAs($writer)
            ->from(route('studio.episodes'))
            ->post(route('studio.episodes.submit', $episode))
            ->assertRedirect(route('studio.episodes'))
            ->assertSessionHasErrors('tanggung_jawab');

        $this->assertSame(EpisodeStatus::Draft, $episode->fresh()->status);

        $this->actingAs($writer)
            ->post(route('studio.episodes.submit', $episode), ['tanggung_jawab' => '1'])
            ->assertRedirect();

        $this->assertSame(EpisodeStatus::Submitted, $episode->fresh()->status);
        $this->assertTrue(
            ResponsibilityAcceptance::query()
                ->where('user_id', $writer->id)
                ->where('context', ResponsibilityAcceptanceRecorder::CONTEXT_EPISODE)
                ->where('subject_type', Episode::class)
                ->where('subject_id', $episode->id)
                ->exists()
        );
    }

    /**
     * @return array{0: User, 1: Episode}
     */
    private function writerWithDraftEpisode(): array
    {
        $writer = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($writer);

        $channel = Channel::query()->create([
            'user_id' => $writer->id,
            'name' => 'Kanal Tanggung Jawab',
            'slug' => 'kanal-tanggung-jawab',
            'status' => 'draft',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi-tanggung-jawab']);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Tanggung Jawab',
            'slug' => 'serial-tanggung-jawab',
            'synopsis' => 'Sinopsis uji pernyataan.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'draft',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ]);
        $episode = Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Bab uji',
            'body' => 'Naskah yang akan dikirim ke editor.',
            'access' => 'free',
            'status' => EpisodeStatus::Draft,
            'word_count' => 8,
        ]);

        return [$writer, $episode];
    }
}
