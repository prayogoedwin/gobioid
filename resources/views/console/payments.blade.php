@extends('layouts.console')
@section('content')
<div class="grid sm:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Nilai transaksi</div><div class="font-display text-2xl font-semibold">@rp($gross)</div></div>
    <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Bagian penulis</div><div class="font-display text-2xl font-semibold">@rp($authorShare)</div></div>
    <div class="bg-white rounded-xl border border-ink-100 p-5"><div class="text-xs text-ink-400">Bagian GOBIO</div><div class="font-display text-2xl font-semibold">@rp($platformShare)</div></div>
</div>
<div class="mb-4">
    <select id="filter-status" class="border border-ink-100 rounded-lg px-3 py-2 text-sm bg-white">
        <option value="">Semua status</option>
        <option value="pending" @selected($status === 'pending')>Pending</option>
        <option value="paid" @selected($status === 'paid')>Paid</option>
        <option value="failed" @selected($status === 'failed')>Failed</option>
    </select>
</div>
<div class="dt-wrap">
    <table id="payments-table" class="w-full">
        <thead>
            <tr>
                <th>Pembaca</th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Invoice</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    const table = gobioTable('#payments-table', {
        ajax: {
            url: @json(route('console.payments.data')),
            data: function (d) { d.status = document.getElementById('filter-status').value; }
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'user_name', name: 'user.name', orderable: false },
            { data: 'amount_label', name: 'amount' },
            { data: 'status', name: 'status' },
            { data: 'invoice', name: 'mayar_invoice_id' }
        ]
    });
    $('#filter-status').on('change', function () { table.ajax.reload(); });
</script>
@endpush
