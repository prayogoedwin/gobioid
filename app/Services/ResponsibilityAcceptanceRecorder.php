<?php

namespace App\Services;

use App\Models\ResponsibilityAcceptance;
use App\Models\User;
use App\Support\AuthorResponsibility;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResponsibilityAcceptanceRecorder
{
    public const CONTEXT_ACCOUNT = 'account';

    public const CONTEXT_WRITER = 'writer';

    public const CONTEXT_EPISODE = 'episode';

    public function requireAndRecord(Request $request, User $user, string $context, ?Model $subject = null): ResponsibilityAcceptance
    {
        $request->validate(AuthorResponsibility::rules(), AuthorResponsibility::messages());

        return ResponsibilityAcceptance::query()->create([
            'user_id' => $user->id,
            'context' => $context,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'statement_version' => AuthorResponsibility::VERSION,
            'statement' => AuthorResponsibility::statement(),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);
    }
}
