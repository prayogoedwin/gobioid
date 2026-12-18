<?php

namespace App\Http\Controllers\Gobio;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessage;
use App\Services\Mail\MailConfigurator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public const INBOX = 'gobio.web.id@gmail.com';

    public function __construct(private MailConfigurator $mail) {}

    public function show(): View
    {
        return view('gobio.contact', [
            'inbox' => self::INBOX,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $name = trim(strip_tags($validated['name']));
        $email = trim($validated['email']);
        $message = trim(strip_tags($validated['message']));

        $this->mail->apply();

        try {
            Mail::to(self::INBOX)->send(new ContactMessage($name, $email, $message));
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->withErrors([
                    'message' => 'Pesan belum terkirim. Silakan coba lagi atau kirim langsung ke '.self::INBOX.'.',
                ]);
        }

        return redirect()
            ->route('contact')
            ->with('status', 'Pesan terkirim. Kami akan membalas ke email Anda.');
    }
}
