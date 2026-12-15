<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\GobioRoles;
use App\Support\QuerySearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->allows($request);

        return view('console.logs', [
            'role' => $this->roleFilter($request),
            'roles' => GobioRoles::labelsForWebLogs(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $this->allows($request);

        $role = $this->roleFilter($request);

        $query = AuditLog::query()
            ->visibleOnWeb()
            ->select('audit_logs.*')
            ->with(['actor:id,name,email', 'actor.roles']);

        if ($role !== '') {
            $query->where(function ($query) use ($role): void {
                $query->where('audit_logs.actor_role', $role)
                    ->orWhere(function ($query) use ($role): void {
                        $query->whereNull('audit_logs.actor_role')
                            ->whereHas('actor.roles', fn ($roles) => $roles->where('roles.name', $role));
                    });
            });
        }

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where(function ($query) use ($like): void {
                    $query->where('audit_logs.action', 'like', $like)
                        ->orWhere('audit_logs.reason', 'like', $like)
                        ->orWhere('audit_logs.ip_address', 'like', $like)
                        ->orWhere('audit_logs.actor_role', 'like', $like)
                        ->orWhereHas('actor', fn ($actor) => $actor->where('name', 'like', $like)->orWhere('email', 'like', $like));
                });
            }, true)
            ->addColumn('actor_name', fn (AuditLog $log): string => e($log->actor?->name ?? 'Sistem').'<div class="text-[11px] text-ink-400">'.e($log->actor?->email ?? '—').'</div>')
            ->addColumn('role_label', function (AuditLog $log): string {
                $role = $log->actor_role ?: GobioRoles::primary($log->actor);

                return $role ? e(GobioRoles::label($role)) : '—';
            })
            ->addColumn('subject_label', function (AuditLog $log): string {
                if ($log->subject_type === null) {
                    return '—';
                }

                return e(class_basename($log->subject_type)).($log->subject_id ? ' #'.$log->subject_id : '');
            })
            ->addColumn('when', fn (AuditLog $log): string => e($log->created_at?->format('d M Y H:i') ?? '—'))
            ->editColumn('action', fn (AuditLog $log): string => e($log->action))
            ->editColumn('before', fn (AuditLog $log): string => e($log->before ?? '—'))
            ->editColumn('after', fn (AuditLog $log): string => e($log->after ?? '—'))
            ->editColumn('reason', fn (AuditLog $log): string => e($log->reason ?? '—'))
            ->editColumn('ip_address', fn (AuditLog $log): string => e($log->ip_address ?? '—'))
            ->rawColumns(['actor_name'])
            ->toJson();
    }

    private function roleFilter(Request $request): string
    {
        $role = (string) $request->string('role');

        return array_key_exists($role, GobioRoles::labelsForWebLogs()) ? $role : '';
    }

    private function allows(Request $request): void
    {
        if (! GobioRoles::isSuperAdmin($request->user())) {
            abort(403);
        }
    }
}
