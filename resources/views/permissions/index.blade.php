@extends('layouts.console')
@section('content')
<div class="flex items-center justify-between mb-4">
    <div>
        <h1 class="font-display text-2xl font-semibold">Permission</h1>
        <p class="text-sm text-ink-400 mt-1">Kelola hak akses sistem</p>
    </div>
    <div class="flex gap-2">
        @if (auth()->user()->hasPermission('download-permissions'))
            <a href="{{ route('permissions.export') }}" class="border border-ink-100 rounded-lg px-4 py-2 text-sm font-semibold">Unduh Excel</a>
        @endif
        @if (auth()->user()->hasPermission('create-permissions'))
            <a href="{{ route('permissions.create') }}" class="bg-ink-900 text-white rounded-lg px-4 py-2 text-sm font-semibold">Tambah Permission</a>
        @endif
    </div>
</div>
<div class="dt-wrap">
    <table id="permissions-table" class="w-full">
        <thead>
            <tr>
                <th>Permission</th>
                <th>Dipakai role</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    gobioTable('#permissions-table', {
        ajax: { url: @json(route('permissions.data')) },
        order: [[0, 'asc']],
        columns: [
            { data: 'name', name: 'name' },
            { data: 'roles_count', name: 'roles_count', searchable: false },
            { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
</script>
@endpush
