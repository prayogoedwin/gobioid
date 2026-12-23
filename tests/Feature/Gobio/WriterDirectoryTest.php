<?php

namespace Tests\Feature\Gobio;

use App\Models\Channel;
use App\Models\User;
use App\Services\AccountProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WriterDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (File::glob(public_path('penulis-foto/*')) as $file) {
            if (is_file($file) && basename($file) !== '.gitkeep') {
                @unlink($file);
            }
        }

        parent::tearDown();
    }

    public function test_public_writers_page_lists_photo_name_and_province(): void
    {
        $writer = $this->publishedWriter('Sari Pena', 'Jawa Tengah');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Penulis')
            ->assertSee(asset('images/gobio-logo.png'), false)
            ->assertSee(asset('favicon.ico'), false)
            ->assertSee(asset('apple-touch-icon.png'), false);

        $this->get(route('writers.index'))
            ->assertOk()
            ->assertSee('Sari Pena')
            ->assertSee('Jawa Tengah')
            ->assertSee(route('writers.show', $writer), false);
    }

    public function test_writer_can_save_photo_and_province(): void
    {
        $writer = User::factory()->create();
        app(AccountProvisioner::class)->activateWriter($writer);

        $this->actingAs($writer)
            ->put(route('studio.profile.update'), [
                'pen_name' => 'Sari Pena',
                'bio' => 'Penulis memoar.',
                'province' => 'Bali',
                'photo' => UploadedFile::fake()->image('sari.jpg', 80, 80),
            ])
            ->assertRedirect();

        $profile = $writer->fresh()->authorProfile;
        $this->assertSame('Bali', $profile->province);
        $this->assertNotNull($profile->photo_path);
        $this->assertFileExists(public_path($profile->photo_path));
    }

    private function publishedWriter(string $penName, string $province): User
    {
        $writer = User::factory()->create(['name' => $penName]);
        app(AccountProvisioner::class)->activateWriter($writer);
        $writer->authorProfile->update([
            'pen_name' => $penName,
            'province' => $province,
        ]);

        Channel::query()->create([
            'user_id' => $writer->id,
            'name' => 'Kanal '.$penName,
            'slug' => 'kanal-'.uniqid(),
            'status' => 'published',
            'color' => '#8A5A2B',
        ]);

        return $writer;
    }
}
