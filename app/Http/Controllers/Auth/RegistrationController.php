<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountProvisioner;
use App\Services\AuditLogger;
use App\Services\ResponsibilityAcceptanceRecorder;
use App\Support\AuthorResponsibility;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(
        private AccountProvisioner $accounts,
        private AuditLogger $audit,
        private ResponsibilityAcceptanceRecorder $responsibility,
    ) {}

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'regex:/^08[0-9]{8,13}$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], AuthorResponsibility::rules()), AuthorResponsibility::messages());

        $user = DB::transaction(function () use ($request, $validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
            ]);

            $this->accounts->provision($user);
            $this->responsibility->requireAndRecord(
                $request,
                $user,
                ResponsibilityAcceptanceRecorder::CONTEXT_ACCOUNT,
                $user,
            );

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $this->audit->log($user, 'Registrasi', User::class, $user->id, null, $user->email, null, $request);

        return redirect()->route('verification.notice');
    }
}
