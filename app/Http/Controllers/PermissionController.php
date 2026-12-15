<?php

namespace App\Http\Controllers;

use App\Exports\PermissionsExport;
use App\Models\Permission;
use App\Services\AuditLogger;
use App\Support\GobioRoles;
use App\Support\GobioTable;
use App\Support\QuerySearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class PermissionController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('permissions.index');
    }

    public function data(Request $request): JsonResponse
    {
        $actor = $request->user();
        $query = Permission::query()->select('permissions.*')->withCount('roles');

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where('permissions.name', 'like', $like);
            }, true)
            ->addColumn('actions', function (Permission $permission) use ($actor): string {
                $buttons = [];

                if ($actor->hasPermission('show-permissions')) {
                    $buttons[] = ['type' => 'link', 'label' => 'Lihat', 'url' => route('permissions.show', $permission)];
                }

                if ($actor->hasPermission('edit-permissions')) {
                    $buttons[] = ['type' => 'link', 'label' => 'Edit', 'url' => route('permissions.edit', $permission)];
                }

                if ($actor->hasPermission('delete-permissions')) {
                    $buttons[] = [
                        'type' => 'form',
                        'label' => 'Hapus',
                        'url' => route('permissions.destroy', $permission),
                        'method' => 'DELETE',
                        'confirm' => 'Hapus permission ini?',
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
        return Excel::download(new PermissionsExport, 'permissions-'.date('Y-m-d').'.xlsx');
    }

    public function create(): View
    {
        return view('permissions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
        ]);

        $permission = Permission::query()->create($validated);
        $this->audit->log($request->user(), 'Tambah permission', Permission::class, $permission->id, null, $permission->name, null, $request);

        return to_route('permissions.index')->with('status', 'Permission ditambahkan.');
    }

    public function show(Permission $permission): View
    {
        $permission->load('roles');

        if (GobioRoles::isHiddenFrom(request()->user(), GobioRoles::SUPER_ADMIN)) {
            $permission->setRelation(
                'roles',
                $permission->roles->reject(fn ($role) => $role->name === GobioRoles::SUPER_ADMIN)->values(),
            );
        }

        return view('permissions.show', compact('permission'));
    }

    public function edit(Permission $permission): View
    {
        return view('permissions.edit', compact('permission'));
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name,'.$permission->id],
        ]);

        $before = $permission->name;
        $permission->update($validated);
        $this->audit->log($request->user(), 'Ubah permission', Permission::class, $permission->id, $before, $permission->name, null, $request);

        return to_route('permissions.index')->with('status', 'Permission diperbarui.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        $this->audit->log($request->user(), 'Hapus permission', Permission::class, $permission->id, $permission->name, 'dihapus', null, $request);
        $permission->delete();

        return to_route('permissions.index')->with('status', 'Permission dihapus.');
    }
}
