<?php

namespace Tests\Feature\Gobio;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Story;
use App\Models\User;
use App\Services\AccountProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class EpisodeEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (File::glob(public_path('episode-images/*')) as $file) {
            if (is_file($file) && basename($file) !== '.gitkeep') {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_studio_episode_form_loads_the_rich_editor(): void
    {
        [$writer] = $this->writerWithStory();

        $this->actingAs($writer)
            ->get(route('studio.episodes'))
            ->assertOk()
            ->assertSee('summernote', false)
            ->assertSee('Gambar bisa diunggah', false)
            ->assertDontSee('tanpa HTML', false);
    }

    public function test_writer_can_save_formatted_html_and_image_urls(): void
    {
        [$writer, $story] = $this->writerWithStory();

        $this->actingAs($writer)
            ->post(route('studio.episodes.store'), [
                'story_id' => $story->id,
                'number' => 1,
                'title' => 'Bab bergambar',
                'body' => '<p>Awal cerita.</p><img src="https://cdn.example.com/foto.jpg" alt="Foto"><p onclick="alert(1)">Lanjutan <script>alert(1)</script>naskah.</p>',
                'access' => 'free',
            ])
            ->assertRedirect(route('studio.episodes'));

        $episode = Episode::query()->first();

        $this->assertNotNull($episode);
        $this->assertStringContainsString('<p>', $episode->body);
        $this->assertStringContainsString('https://cdn.example.com/foto.jpg', $episode->body);
        $this->assertStringContainsString('Awal cerita.', $episode->body);
        $this->assertStringNotContainsString('<script', $episode->body);
        $this->assertStringNotContainsString('onclick', $episode->body);
        $this->assertGreaterThan(0, $episode->word_count);
    }

    public function test_empty_editor_markup_is_rejected(): void
    {
        [$writer, $story] = $this->writerWithStory();

        $this->actingAs($writer)
            ->from(route('studio.episodes'))
            ->post(route('studio.episodes.store'), [
                'story_id' => $story->id,
                'number' => 1,
                'title' => 'Kosong',
                'body' => '<p><br></p>',
                'access' => 'free',
            ])
            ->assertRedirect(route('studio.episodes'))
            ->assertSessionHasErrors('body');
    }

    public function test_plain_text_episodes_still_render_with_line_breaks(): void
    {
        $story = $this->publishedStory();
        Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Teks lama',
            'body' => "Baris satu\nBaris dua",
            'access' => 'free',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 4,
        ]);

        $this->get(route('stories.read', [$story, 1]))
            ->assertOk()
            ->assertSee('Baris satu', false)
            ->assertSee('Baris dua', false)
            ->assertSee('<br>', false);
    }

    public function test_formatted_episode_renders_on_the_public_page_without_scripts(): void
    {
        $story = $this->publishedStory();
        Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Bab kaya',
            'body' => '<p>Paragraf aman.</p><img src="https://cdn.example.com/foto.jpg" alt="Foto"><script>alert(1)</script>',
            'access' => 'free',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 2,
        ]);

        $this->get(route('stories.read', [$story, 1]))
            ->assertOk()
            ->assertSee('Paragraf aman.', false)
            ->assertSee('https://cdn.example.com/foto.jpg', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('alert(1)', false);
    }

    public function test_writer_can_upload_an_episode_image(): void
    {
        [$writer] = $this->writerWithStory();

        $response = $this->actingAs($writer)
            ->postJson(route('studio.episodes.image'), [
                'image' => UploadedFile::fake()->image('adegan.jpg', 80, 80),
            ]);

        $response->assertOk()->assertJsonStructure(['url']);

        $url = $response->json('url');
        $this->assertIsString($url);
        $this->assertStringStartsWith('/episode-images/', $url);
        $this->assertFileExists(public_path(ltrim($url, '/')));
    }

    public function test_reader_cannot_upload_an_episode_image(): void
    {
        $reader = User::factory()->create();
        app(AccountProvisioner::class)->provision($reader);

        $this->actingAs($reader)
            ->postJson(route('studio.episodes.image'), [
                'image' => UploadedFile::fake()->image('adegan.jpg', 80, 80),
            ])
            ->assertRedirect(route('studio.dashboard'));
    }

    public function test_published_episode_cannot_be_edited(): void
    {
        [$writer, $story] = $this->writerWithStory();
        $episode = Episode::query()->create([
            'story_id' => $story->id,
            'number' => 1,
            'title' => 'Sudah terbit',
            'body' => 'Naskah final.',
            'access' => 'free',
            'status' => EpisodeStatus::Published,
            'published_at' => now(),
            'word_count' => 2,
        ]);

        $this->actingAs($writer)
            ->put(route('studio.episodes.update', $episode), [
                'story_id' => $story->id,
                'number' => 1,
                'title' => 'Diubah',
                'body' => '<p>Naskah diubah.</p>',
                'access' => 'free',
            ])
            ->assertForbidden();

        $this->assertSame('Naskah final.', $episode->fresh()->body);
    }

    /**
     * @return array{0: User, 1: Story}
     */
    private function writerWithStory(): array
    {
        $writer = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($writer);

        $channel = Channel::query()->create([
            'user_id' => $writer->id,
            'name' => 'Kanal Naskah',
            'slug' => 'kanal-naskah-'.uniqid(),
            'status' => 'draft',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create([
            'name' => 'Biografi',
            'slug' => 'biografi-naskah-'.uniqid(),
        ]);
        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Naskah',
            'slug' => 'serial-naskah-'.uniqid(),
            'synopsis' => 'Sinopsis uji naskah.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'draft',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ]);

        return [$writer, $story];
    }

    private function publishedStory(): Story
    {
        $author = User::factory()->create();
        $channel = Channel::query()->create([
            'user_id' => $author->id,
            'name' => 'Kanal Publik',
            'slug' => 'kanal-publik-'.uniqid(),
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->firstOrCreate(
            ['slug' => 'biografi-baca'],
            ['name' => 'Biografi'],
        );

        return Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'title' => 'Serial Publik',
            'slug' => 'serial-publik-'.uniqid(),
            'synopsis' => 'Sinopsis publik.',
            'price' => 0,
            'free_episode_count' => 1,
            'status' => 'published',
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ]);
    }
}
