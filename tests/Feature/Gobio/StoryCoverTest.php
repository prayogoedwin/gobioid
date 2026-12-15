<?php

namespace Tests\Feature\Gobio;

use App\Models\Category;
use App\Models\Channel;
use App\Models\Story;
use App\Models\User;
use App\Services\AccountProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class StoryCoverTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('covers'));

        parent::tearDown();
    }

    public function test_writer_can_create_a_story_with_gradient_cover(): void
    {
        [$writer, $channel, $category] = $this->writerWithChannel();

        $this->actingAs($writer)
            ->get(route('studio.stories'))
            ->assertOk()
            ->assertSee('Gradien warna')
            ->assertSee('Unggah gambar')
            ->assertSee('Tautan gambar');

        $this->actingAs($writer)
            ->post(route('studio.stories.store'), $this->storyPayload($channel, $category, [
                'cover_type' => 'gradient',
                'cover_from' => '#112233',
                'cover_to' => '#445566',
            ]))
            ->assertRedirect();

        $story = Story::query()->first();

        $this->assertNotNull($story);
        $this->assertSame('gradient', $story->cover_type);
        $this->assertSame('#112233', $story->cover_from);
        $this->assertNull($story->coverImageUrl());
    }

    public function test_writer_can_create_a_story_with_uploaded_cover(): void
    {
        [$writer, $channel, $category] = $this->writerWithChannel();

        $this->actingAs($writer)
            ->post(route('studio.stories.store'), $this->storyPayload($channel, $category, [
                'cover_type' => 'upload',
                'cover_file' => UploadedFile::fake()->image('sampul.jpg', 400, 600),
            ]))
            ->assertRedirect();

        $story = Story::query()->first();

        $this->assertNotNull($story);
        $this->assertSame('upload', $story->cover_type);
        $this->assertNotNull($story->cover_path);
        $this->assertFileExists(public_path($story->cover_path));
        $this->assertStringContainsString('/covers/', $story->coverImageUrl());
    }

    public function test_writer_can_create_a_story_with_cover_link(): void
    {
        [$writer, $channel, $category] = $this->writerWithChannel();

        $this->actingAs($writer)
            ->post(route('studio.stories.store'), $this->storyPayload($channel, $category, [
                'cover_type' => 'link',
                'cover_url' => 'https://cdn.example.com/cover.jpg',
            ]))
            ->assertRedirect();

        $story = Story::query()->first();

        $this->assertNotNull($story);
        $this->assertSame('link', $story->cover_type);
        $this->assertSame('https://cdn.example.com/cover.jpg', $story->coverImageUrl());
    }

    /**
     * @return array{0: User, 1: Channel, 2: Category}
     */
    private function writerWithChannel(): array
    {
        $writer = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($writer);

        $channel = Channel::query()->create([
            'user_id' => $writer->id,
            'name' => 'Kanal Cover',
            'slug' => 'kanal-cover',
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);
        $category = Category::query()->create(['name' => 'Biografi', 'slug' => 'biografi-cover']);

        return [$writer, $channel, $category];
    }

    /**
     * @param  array<string, mixed>  $cover
     * @return array<string, mixed>
     */
    private function storyPayload(Channel $channel, Category $category, array $cover): array
    {
        return array_merge([
            'title' => 'Serial Cover Uji',
            'synopsis' => 'Sinopsis untuk menguji pilihan cover.',
            'channel_id' => $channel->id,
            'category_id' => $category->id,
            'price' => 0,
            'free_episode_count' => 1,
            'cover_from' => '#8A5A2B',
            'cover_to' => '#2B1A0E',
        ], $cover);
    }
}
