@extends('layouts.console')
@section('content')
<div class="flex items-center justify-between mb-4">
    <div>
        <h1 class="font-display text-2xl font-semibold">Role</h1>
        <p class="text-sm text-ink-400 mt-1">Kelola role dan hak aksesnya</p>
    </div>
    <div class="flex gap-2">
        @if (auth()->user()->hasPermission('download-roles'))
            <a href="{{ route('roles.export') }}" class="border border-ink-100 rounded-lg px-4 py-2 text-sm font-semibold">Unduh Excel</a>
        @endif
        @if (auth()->user()->hasPermission('create-roles'))
            <a href="{{ route('roles.create') }}" class="bg-ink-900 text-white rounded-lg px-4 py-2 text-sm font-semibold">Tambah Role</a>
        @endif
    </div>
</div>
<div class="dt-wrap">
    <table id="roles-table" class="w-full">
        <thead>
            <tr>
                <th>Role</th>
                <th>Permission</th>
                <th>Pengguna</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    gobioTable('#roles-table', {
        ajax: { url: @json(route('roles.data')) },
        order: [[0, 'asc']],
        columns: [
            { data: 'label', name: 'name' },
            { data: 'permissions_count', name: 'permissions_count', searchable: false },
            { data: 'users_count', name: 'users_count', searchable: false },
            { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
</script>
@endpush
