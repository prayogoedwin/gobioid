<?php

namespace App\Http\Controllers;

use App\Exports\RolesExport;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Support\GobioRoles;
use App\Support\GobioTable;
use App\Support\QuerySearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class RoleController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('roles.index');
    }

    public function data(Request $request): JsonResponse
    {
        $actor = $request->user();
        $query = Role::query()
            ->select('roles.*')
            ->withCount(['permissions', 'users'])
            ->when(
                GobioRoles::isHiddenFrom($actor, GobioRoles::SUPER_ADMIN),
                fn ($query) => $query->where('name', '!=', GobioRoles::SUPER_ADMIN),
            );

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where('roles.name', 'like', $like);
            }, true)
            ->addColumn('label', fn (Role $role): string => e(GobioRoles::label($role->name)))
            ->addColumn('actions', function (Role $role) use ($actor): string {
                $buttons = [];

                if ($actor->hasPermission('show-roles')) {
                    $buttons[] = ['type' => 'link', 'label' => 'Lihat', 'url' => route('roles.show', $role)];
                }

                if ($actor->hasPermission('edit-roles')) {
                    $buttons[] = ['type' => 'link', 'label' => 'Edit', 'url' => route('roles.edit', $role)];
                }

                if ($actor->hasPermission('delete-roles') && $role->name !== GobioRoles::SUPER_ADMIN) {
                    $buttons[] = [
                        'type' => 'form',
                        'label' => 'Hapus',
                        'url' => route('roles.destroy', $role),
                        'method' => 'DELETE',
                        'confirm' => 'Hapus role ini?',
                        'class' => 'dt-btn dt-btn-danger',
                    ];
                }

                return GobioTable::actions($buttons);
            })
            ->rawColumns(['actions'])
            ->toJson();
    }

    public function export()
    {
        return Excel::download(new RolesExport, 'roles-'.date('Y-m-d').'.xlsx');
    }

    public function create(): View
    {
        return view('roles.create', [
            'groupedPermissions' => $this->groupPermissions(Permission::query()->orderBy('name')->get()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $this->guardSuperAdminName($request, $validated['name']);

        $role = Role::query()->create(['name' => $validated['name']]);
        $role->permissions()->sync($validated['permissions'] ?? []);
        $this->audit->log($request->user(), 'Tambah role', Role::class, $role->id, null, $role->name, null, $request);

        return to_route('roles.index')->with('status', 'Role ditambahkan.');
    }

    public function show(Request $request, Role $role): View
    {
        $this->guardVisible($request, $role);
        $role->load('permissions', 'users');

        return view('roles.show', compact('role'));
    }

    public function edit(Request $request, Role $role): View
    {
        $this->guardVisible($request, $role);
        $role->load('permissions');

        return view('roles.edit', [
            'role' => $role,
            'groupedPermissions' => $this->groupPermissions(Permission::query()->orderBy('name')->get()),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->guardVisible($request, $role);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        if ($role->name === GobioRoles::SUPER_ADMIN) {
            $validated['name'] = GobioRoles::SUPER_ADMIN;
        } else {
            $this->guardSuperAdminName($request, $validated['name']);
        }

        $before = $role->name;
        $role->update(['name' => $validated['name']]);
        $role->permissions()->sync($validated['permissions'] ?? []);
        $this->audit->log($request->user(), 'Ubah role', Role::class, $role->id, $before, $role->name, null, $request);

        return to_route('roles.index')->with('status', 'Role diperbarui.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->guardVisible($request, $role);

        if ($role->name === GobioRoles::SUPER_ADMIN) {
            abort(403);
        }

        $this->audit->log($request->user(), 'Hapus role', Role::class, $role->id, $role->name, 'dihapus', null, $request);
        $role->delete();

        return to_route('roles.index')->with('status', 'Role dihapus.');
    }

    private function guardVisible(Request $request, Role $role): void
    {
        if (GobioRoles::isHiddenFrom($request->user(), $role->name)) {
            abort(404);
        }
    }

    private function guardSuperAdminName(Request $request, string $name): void
    {
        if (GobioRoles::isHiddenFrom($request->user(), Str::slug($name))) {
            throw ValidationException::withMessages([
                'name' => 'Role Super Admin hanya dikelola Super Admin.',
            ]);
        }
    }

    /**
     * @param  Collection<int, Permission>  $permissions
     * @return array<string, array{name: string, permissions: list<array{id: int, name: string, action: string, label: string}>}>
     */
    private function groupPermissions($permissions): array
    {
        $grouped = [];

        foreach ($permissions as $permission) {
            $parts = explode('-', $permission->name);

            if (count($parts) >= 2) {
                $action = $parts[0];
                $resource = implode('-', array_slice($parts, 1));
            } else {
                $action = 'other';
                $resource = $permission->name;
            }

            if (! isset($grouped[$resource])) {
                $grouped[$resource] = [
                    'name' => ucfirst(str_replace('-', ' ', $resource)),
                    'permissions' => [],
                ];
            }

            $grouped[$resource]['permissions'][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'action' => $action,
                'label' => ucfirst($action),
            ];
        }

        ksort($grouped);

        foreach ($grouped as &$group) {
            usort($group['permissions'], function ($a, $b) {
                $order = ['view' => 1, 'show' => 2, 'create' => 3, 'edit' => 4, 'download' => 5, 'delete' => 6, 'manage' => 7];
                $orderA = $order[$a['action']] ?? 99;
                $orderB = $order[$b['action']] ?? 99;

                return $orderA <=> $orderB;
            });
        }

        return $grouped;
    }
}
