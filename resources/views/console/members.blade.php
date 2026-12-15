@extends('layouts.console')
@section('content')
<h1 class="font-display text-2xl font-semibold mb-4">Pengguna</h1>
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-5">
    @foreach (['all' => ['Semua', $totals['all']], 'pembaca' => ['Pembaca', $totals['pembaca']], 'penulis' => ['Penulis', $totals['penulis']], 'staf' => ['Staf', $totals['staf']], 'ditangguhkan' => ['Ditangguhkan', $totals['ditangguhkan']]] as $key => [$label, $count])
        <button type="button" data-kind="{{ $key === 'ditangguhkan' ? '' : ($key === 'all' ? '' : $key) }}" data-status="{{ $key === 'ditangguhkan' ? 'ditangguhkan' : '' }}" class="filter-card bg-white rounded-xl border px-4 py-3 text-left {{ ($key === 'all' && $kind === '' && $status === '') || $kind === $key || ($key === 'ditangguhkan' && $status === 'ditangguhkan') ? 'border-ink-900' : 'border-ink-100' }}">
            <div class="text-xs text-ink-400">{{ $label }}</div>
            <div class="font-display text-2xl font-semibold">{{ number_format($count) }}</div>
        </button>
    @endforeach
</div>
<div class="bg-white rounded-xl border border-ink-100 p-3 mb-4 grid md:grid-cols-4 gap-2 text-sm">
    <select id="filter-role" class="border border-ink-100 rounded-lg px-3 py-2">
        <option value="">Semua role</option>
        @foreach ($roleOptions as $value => $label)
            <option value="{{ $value }}" @selected($role === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <select id="filter-kind" class="border border-ink-100 rounded-lg px-3 py-2">
        <option value="">Semua jenis</option>
        <option value="pembaca" @selected($kind === 'pembaca')>Pembaca</option>
        <option value="penulis" @selected($kind === 'penulis')>Penulis</option>
        <option value="staf" @selected($kind === 'staf')>Staf</option>
    </select>
    <select id="filter-status" class="border border-ink-100 rounded-lg px-3 py-2">
        <option value="">Semua status</option>
        <option value="aktif" @selected($status === 'aktif')>Aktif</option>
        <option value="ditangguhkan" @selected($status === 'ditangguhkan')>Ditangguhkan</option>
    </select>
</div>
<div class="dt-wrap">
    <table id="members-table" class="w-full">
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Bergabung</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    const table = gobioTable('#members-table', {
        ajax: {
            url: @json(route('console.members.data')),
            data: function (d) {
                d.role = document.getElementById('filter-role').value;
                d.kind = document.getElementById('filter-kind').value;
                d.status = document.getElementById('filter-status').value;
            }
        },
        order: [[4, 'desc']],
        columns: [
            { data: 'name', name: 'name' },
            { data: 'email_label', name: 'email' },
            { data: 'role_label', name: 'roles.name', orderable: false, searchable: false },
            { data: 'status_label', name: 'is_suspended', searchable: false },
            { data: 'joined', name: 'created_at' },
            { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
    $('#filter-role, #filter-kind, #filter-status').on('change', function () { table.ajax.reload(); });
    document.querySelectorAll('.filter-card').forEach(function (card) {
        card.addEventListener('click', function () {
            document.getElementById('filter-kind').value = card.dataset.kind || '';
            document.getElementById('filter-status').value = card.dataset.status || '';
            table.ajax.reload();
        });
    });
</script>
@endpush
