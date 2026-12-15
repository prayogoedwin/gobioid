<?php

namespace App\Exports;

use App\Models\Role;
use App\Support\GobioRoles;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RolesExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        $query = Role::query()->withCount('users', 'permissions');

        if (auth()->user() && GobioRoles::isHiddenFrom(auth()->user(), GobioRoles::SUPER_ADMIN)) {
            $query->where('name', '!=', GobioRoles::SUPER_ADMIN);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Name',
            'Total Users',
            'Total Permissions',
            'Created At',
        ];
    }

    public function map($role): array
    {
        return [
            $role->id,
            $role->name,
            $role->users_count,
            $role->permissions_count,
            $role->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
