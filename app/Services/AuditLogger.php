<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\GobioRoles;
use Illuminate\Http\Request;

class AuditLogger
{
    public function log(
        ?User $actor,
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?string $before = null,
        ?string $after = null,
        ?string $reason = null,
        ?Request $request = null,
    ): void {
        AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'actor_role' => GobioRoles::primary($actor),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'ip_address' => $request?->ip(),
        ]);
    }
}
