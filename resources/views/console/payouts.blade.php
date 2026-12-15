@extends('layouts.console')
@section('content')
<div class="mb-4">
    <select id="filter-status" class="border border-ink-100 rounded-lg px-3 py-2 text-sm bg-white">
        <option value="">Semua status</option>
        <option value="requested" @selected($status === 'requested')>Menunggu</option>
        <option value="paid" @selected($status === 'paid')>Dibayar</option>
    </select>
</div>
<div class="dt-wrap">
    <table id="payouts-table" class="w-full">
        <thead>
            <tr>
                <th>Penulis</th>
                <th>Rekening</th>
                <th>Nominal</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    const table = gobioTable('#payouts-table', {
        ajax: {
            url: @json(route('console.payouts.data')),
            data: function (d) { d.status = document.getElementById('filter-status').value; }
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'author', name: 'user.name', orderable: false },
            { data: 'account', orderable: false, searchable: false },
            { data: 'amount_label', name: 'amount' },
            { data: 'status', name: 'status' },
            { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
    $('#filter-status').on('change', function () { table.ajax.reload(); });
</script>
@endpush
