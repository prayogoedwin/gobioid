@extends('layouts.console')
@section('content')
<div class="mb-4">
    <h1 class="font-display text-2xl font-semibold">Log aksi</h1>
    <p class="text-sm text-ink-500 mt-1">Riwayat perubahan di aplikasi. Aksi Super Admin tidak ditampilkan di sini.</p>
</div>
<div class="mb-4">
    <select id="filter-role" class="border border-ink-100 rounded-lg px-3 py-2 text-sm bg-white">
        <option value="">Semua role</option>
        @foreach ($roles as $name => $label)
            <option value="{{ $name }}" @selected($role === $name)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="dt-wrap">
    <table id="logs-table" class="w-full">
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pengguna</th>
                <th>Role</th>
                <th>Aksi</th>
                <th>Objek</th>
                <th>Sebelum</th>
                <th>Sesudah</th>
                <th>Catatan</th>
                <th>IP</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    const table = gobioTable('#logs-table', {
        ajax: {
            url: @json(route('console.logs.data')),
            data: function (d) { d.role = document.getElementById('filter-role').value; }
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'when', name: 'created_at' },
            { data: 'actor_name', name: 'actor.name', orderable: false },
            { data: 'role_label', name: 'actor_role', orderable: false },
            { data: 'action', name: 'action' },
            { data: 'subject_label', name: 'subject_type', orderable: false },
            { data: 'before', name: 'before' },
            { data: 'after', name: 'after' },
            { data: 'reason', name: 'reason' },
            { data: 'ip_address', name: 'ip_address' }
        ]
    });
    $('#filter-role').on('change', function () { table.ajax.reload(); });
</script>
@endpush
