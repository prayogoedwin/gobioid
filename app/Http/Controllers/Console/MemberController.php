<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RoleAssigner;
use App\Support\GobioRoles;
use App\Support\GobioTable;
use App\Support\QuerySearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class MemberController extends Controller
{
    public function __construct(
        private RoleAssigner $roles,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $this->allows($request);

        $visible = User::query()->visibleTo($request->user());

        return view('console.members', [
            'kind' => $this->kind($request),
            'role' => $this->role($request),
            'status' => $this->status($request),
            'roleOptions' => GobioRoles::labelsFor($request->user()),
            'totals' => [
                'all' => (clone $visible)->count(),
                'pembaca' => (clone $visible)
                    ->whereHas('roles', fn ($query) => $query->where('name', GobioRoles::UMUM))
                    ->whereDoesntHave('authorProfile', fn ($query) => $query->whereNotNull('activated_at'))
                    ->count(),
                'penulis' => (clone $visible)->whereHas('authorProfile', fn ($query) => $query->whereNotNull('activated_at'))->count(),
                'staf' => (clone $visible)->whereHas('roles', fn ($query) => $query->whereIn('name', GobioRoles::staff()))->count(),
                'ditangguhkan' => (clone $visible)->where('is_suspended', true)->count(),
            ],
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->allows($request);

        if (! $request->user()->canManage($user)) {
            abort(403);
        }

        $user->load('roles', 'authorProfile');

        return view('console.members-edit', [
            'member' => $user,
            'assignable' => collect(GobioRoles::labelsFor($request->user()))
                ->filter(fn ($label, $role) => $request->user()->canAssignRole($role)),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->allows($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^08[0-9]{8,13}$/'],
            'role' => ['required', 'string'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'is_suspended' => ['nullable', 'boolean'],
        ]);

        $user->name = trim(strip_tags($validated['name']));
        if ($user->email !== $validated['email']) {
            $user->email = $validated['email'];
            $user->email_verified_at = null;
        }
        $user->phone = $validated['phone'] ?? null;

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->is_suspended = $request->boolean('is_suspended');
        $user->save();

        $this->roles->sync($request->user(), $user, [$validated['role']]);
        $this->audit->log($request->user(), 'Ubah pengguna', User::class, $user->id, null, $user->email, $validated['role'], $request);

        return redirect()->route('console.members')->with('status', 'Pengguna diperbarui.');
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->allows($request);

        if (! $request->user()->canManage($user) || $user->hasRole(GobioRoles::SUPER_ADMIN)) {
            abort(403);
        }

        $user->is_suspended = ! $user->is_suspended;
        $user->save();

        $this->audit->log(
            $request->user(),
            $user->is_suspended ? 'Tangguhkan pengguna' : 'Aktifkan pengguna',
            User::class,
            $user->id,
            $user->is_suspended ? 'aktif' : 'ditangguhkan',
            $user->is_suspended ? 'ditangguhkan' : 'aktif',
            null,
            $request,
        );

        return back()->with('status', $user->is_suspended ? 'Akun ditangguhkan.' : 'Akun diaktifkan kembali.');
    }

    public function sendVerification(Request $request, User $user): RedirectResponse
    {
        $this->allows($request);

        if (! $request->user()->canManage($user)) {
            abort(403);
        }

        if ($user->hasVerifiedEmail()) {
            return back()->with('status', 'Email sudah terverifikasi.');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'email' => 'Gagal mengirim email aktivasi ke '.$user->email.': '.$exception->getMessage(),
            ]);
        }

        $this->audit->log($request->user(), 'Kirim ulang verifikasi email', User::class, $user->id, null, $user->email, null, $request);

        return back()->with('status', 'Email aktivasi dikirim ke '.$user->email.'.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->allows($request);

        if (! $request->user()->canManage($user) || $user->hasRole(GobioRoles::SUPER_ADMIN)) {
            abort(403);
        }

        $this->audit->log($request->user(), 'Hapus pengguna', User::class, $user->id, $user->email, 'dihapus', null, $request);
        $user->delete();

        return redirect()->route('console.members')->with('status', 'Pengguna dihapus.');
    }

    public function data(Request $request): JsonResponse
    {
        $this->allows($request);

        return $this->table($request);
    }

    private function table(Request $request): JsonResponse
    {
        $kind = $this->kind($request);
        $role = $this->role($request);
        $status = $this->status($request);
        $actor = $request->user();

        $query = User::query()
            ->select('users.*')
            ->visibleTo($actor)
            ->with(['roles', 'authorProfile'])
            ->when($role !== '', fn ($query) => $query->whereHas('roles', fn ($inner) => $inner->where('name', $role)))
            ->when($kind === 'penulis', fn ($query) => $query->whereHas('authorProfile', fn ($inner) => $inner->whereNotNull('activated_at')))
            ->when($kind === 'pembaca', function ($query): void {
                $query->whereHas('roles', fn ($inner) => $inner->where('name', GobioRoles::UMUM))
                    ->whereDoesntHave('authorProfile', fn ($inner) => $inner->whereNotNull('activated_at'));
            })
            ->when($kind === 'staf', fn ($query) => $query->whereHas('roles', fn ($inner) => $inner->whereIn('name', GobioRoles::staff())))
            ->when($status === 'aktif', fn ($query) => $query->where('is_suspended', false))
            ->when($status === 'ditangguhkan', fn ($query) => $query->where('is_suspended', true));

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where(function ($query) use ($like): void {
                    $query->where('users.name', 'like', $like)
                        ->orWhere('users.email', 'like', $like)
                        ->orWhere('users.phone', 'like', $like)
                        ->orWhereHas('authorProfile', fn ($inner) => $inner->where('pen_name', 'like', $like));
                });
            }, true)
            ->addColumn('role_label', function (User $user): string {
                $labels = $user->roles->pluck('name')->map(fn ($name) => e(GobioRoles::label($name)))->join(', ');
                $kind = $user->hasRole(GobioRoles::UMUM)
                    ? '<div class="text-[11px] text-ink-400">'.($user->isWriter() ? 'Penulis' : 'Pembaca').'</div>'
                    : '';

                return '<div>'.$labels.$kind.'</div>';
            })
            ->addColumn('email_label', function (User $user): string {
                $badge = $user->hasVerifiedEmail()
                    ? '<span class="dt-badge dt-badge-ok">Terverifikasi</span>'
                    : '<span class="dt-badge dt-badge-warn">Belum verifikasi</span>';

                return '<div>'.e($user->email).'</div><div class="mt-1">'.$badge.'</div>';
            })
            ->addColumn('status_label', function (User $user): string {
                return $user->is_suspended
                    ? '<span class="dt-badge dt-badge-danger">Ditangguhkan</span>'
                    : '<span class="dt-badge dt-badge-ok">Aktif</span>';
            })
            ->addColumn('joined', fn (User $user): string => $user->created_at?->format('d M Y') ?? '—')
            ->addColumn('actions', function (User $user) use ($actor): string {
                if (! $actor->canManage($user)) {
                    return GobioTable::actions([]);
                }

                $buttons = [
                    ['type' => 'link', 'label' => 'Edit', 'url' => route('console.members.edit', $user), 'class' => 'dt-btn'],
                ];

                if (! $user->hasVerifiedEmail()) {
                    $buttons[] = [
                        'type' => 'form',
                        'label' => 'Kirim ulang',
                        'url' => route('console.members.verify.send', $user),
                        'class' => 'dt-btn',
                    ];
                }

                if (! $user->hasRole(GobioRoles::SUPER_ADMIN)) {
                    $buttons[] = [
                        'type' => 'form',
                        'label' => $user->is_suspended ? 'Aktifkan' : 'Tangguhkan',
                        'url' => route('console.members.suspend', $user),
                        'class' => $user->is_suspended ? 'dt-btn' : 'dt-btn dt-btn-warn',
                    ];
                    $buttons[] = [
                        'type' => 'form',
                        'label' => 'Hapus',
                        'url' => route('console.members.destroy', $user),
                        'method' => 'DELETE',
                        'confirm' => 'Hapus akun ini beserta seluruh datanya?',
                        'class' => 'dt-btn dt-btn-danger',
                    ];
                }

                return GobioTable::actions($buttons);
            })
            ->rawColumns(['email_label', 'role_label', 'status_label', 'actions'])
            ->toJson();
    }

    private function allows(Request $request): void
    {
        if (! $request->user()?->hasPermission('manage-users')) {
            abort(403);
        }
    }

    private function kind(Request $request): string
    {
        $kind = (string) $request->string('kind');

        return in_array($kind, ['pembaca', 'penulis', 'staf'], true) ? $kind : '';
    }

    private function role(Request $request): string
    {
        $role = (string) $request->string('role');

        return array_key_exists($role, GobioRoles::labelsFor($request->user())) ? $role : '';
    }

    private function status(Request $request): string
    {
        $status = (string) $request->string('status');

        return in_array($status, ['aktif', 'ditangguhkan'], true) ? $status : '';
    }
}
