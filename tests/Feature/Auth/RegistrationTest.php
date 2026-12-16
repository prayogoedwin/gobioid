<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'tanggung_jawab' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));
        $this->assertFalse(auth()->user()->isWriter());
        $this->assertFalse(auth()->user()->hasVerifiedEmail());

        Notification::assertSentTo(User::query()->where('email', 'test@example.com')->first(), VerifyEmail::class);
    }

    public function test_registration_cannot_self_promote_to_writer(): void
    {
        $this->post('/register', [
            'name' => 'Penulis Baru',
            'email' => 'penulis@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'as' => 'penulis',
            'tanggung_jawab' => '1',
        ]);

        $this->assertAuthenticated();
        $this->assertFalse(auth()->user()->fresh()->isWriter());
    }
}
