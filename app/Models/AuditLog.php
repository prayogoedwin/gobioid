<?php

namespace App\Models;

use App\Support\GobioRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'actor_id',
        'actor_role',
        'action',
        'subject_type',
        'subject_id',
        'before',
        'after',
        'reason',
        'ip_address',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Super Admin actions stay in the table but are omitted from the console list.
     */
    public function scopeVisibleOnWeb(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $query->whereNotNull('audit_logs.actor_role')
                    ->where('audit_logs.actor_role', '!=', GobioRoles::SUPER_ADMIN);
            })->orWhere(function (Builder $query): void {
                $query->whereNull('audit_logs.actor_role')
                    ->where(function (Builder $query): void {
                        $query->whereNull('audit_logs.actor_id')
                            ->orWhereDoesntHave('actor.roles', function ($roles): void {
                                $roles->where('roles.name', GobioRoles::SUPER_ADMIN);
                            });
                    });
            });
        });
    }
}
