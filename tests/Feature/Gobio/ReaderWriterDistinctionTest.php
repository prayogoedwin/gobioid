<?php

namespace Tests\Feature\Gobio;

use App\Models\User;
use App\Services\AccountProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReaderWriterDistinctionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reader_sees_onboarding_instead_of_the_writer_studio(): void
    {
        $reader = User::factory()->create();
        app(AccountProvisioner::class)->provision($reader);

        $this->actingAs($reader)
            ->get(route('studio.dashboard'))
            ->assertOk()
            ->assertSee('Daftar jadi penulis');

        $this->actingAs($reader)
            ->get(route('studio.channels'))
            ->assertRedirect(route('studio.dashboard'));
    }

    public function test_a_reader_can_activate_the_writer_studio(): void
    {
        $reader = User::factory()->create();
        app(AccountProvisioner::class)->provision($reader);

        $this->actingAs($reader)
            ->post(route('studio.activate'), ['tanggung_jawab' => '1'])
            ->assertRedirect(route('studio.dashboard'));

        $this->assertTrue($reader->fresh()->isWriter());

        $this->actingAs($reader->fresh())
            ->get(route('studio.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan');
    }

    public function test_reader_and_writer_see_different_menus_and_logout(): void
    {
        $reader = User::factory()->create();
        app(AccountProvisioner::class)->provision($reader);

        $this->actingAs($reader)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Daftar jadi penulis')
            ->assertSee('Keluar')
            ->assertDontSee('Studio Penulis');

        app(AccountProvisioner::class)->activateWriter($reader);

        $this->actingAs($reader->fresh())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Studio')
            ->assertSee('Keluar')
            ->assertDontSee('Daftar jadi penulis');
    }
}
