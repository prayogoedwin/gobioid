<?php

namespace Tests\Feature\Gobio;

use App\Http\Controllers\Gobio\ContactController;
use App\Mail\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_shows_company_details_and_form(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Hubungi Kami')
            ->assertSee('PT Gobio Media Indonesia')
            ->assertSee('Perum Legok Permai Blok F1')
            ->assertSee('0812 1222 4419')
            ->assertSee('gobio.id')
            ->assertSee(ContactController::INBOX)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="message"', false);
    }

    public function test_contact_form_sends_mail_to_gobio_inbox_with_visitor_reply_to(): void
    {
        Mail::fake();

        $this->post(route('contact.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'message' => 'Saya ingin tanya soal jasa biografi.',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('status');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail): bool {
            return $mail->hasTo(ContactController::INBOX)
                && $mail->hasReplyTo('budi@example.com')
                && $mail->senderName === 'Budi Santoso'
                && $mail->senderEmail === 'budi@example.com'
                && str_contains($mail->bodyMessage, 'jasa biografi');
        });
    }

    public function test_contact_form_requires_fields(): void
    {
        Mail::fake();

        $this->from(route('contact'))
            ->post(route('contact.store'), [])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors(['name', 'email', 'message']);

        Mail::assertNothingOutgoing();
    }
}
