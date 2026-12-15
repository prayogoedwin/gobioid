@extends('layouts.console')
@section('content')
<div class="grid lg:grid-cols-2 gap-5">
    <div class="dt-wrap">
        <h2 class="font-semibold mb-3">Kanal</h2>
        <table id="channels-table" class="w-full">
            <thead>
                <tr>
                    <th>Kanal</th>
                    <th>Penulis</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
        </table>
    </div>
    <div>
        <form method="POST" action="{{ route('console.categories.store') }}" class="flex gap-2 mb-4">
            @csrf
            <input name="name" placeholder="Kategori baru" class="flex-1 border border-ink-100 rounded-lg px-3 py-2 text-sm" required>
            <button class="bg-ink-900 text-white rounded-lg px-4 text-sm font-semibold">Tambah</button>
        </form>
        <div class="grid grid-cols-2 gap-2">
            @foreach ($categories as $category)
                <div class="bg-white rounded-lg border border-ink-100 px-4 py-3 text-sm">{{ $category->name }}</div>
            @endforeach
        </div>
    </div>
</div>
<div class="dt-wrap mt-5">
    <h2 class="font-semibold mb-3">Serial</h2>
    <table id="stories-table" class="w-full">
        <thead>
            <tr>
                <th>Serial</th>
                <th>Kanal</th>
                <th>Harga</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
    </table>
</div>
@endsection
@push('scripts')
<script>
    gobioTable('#channels-table', {
        ajax: { url: @json(route('console.content.channels')) },
        order: [[0, 'desc']],
        columns: [
            { data: 'name_label', name: 'channels.name' },
            { data: 'author', orderable: false, searchable: false },
            { data: 'status', name: 'channels.status' },
            { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
    gobioTable('#stories-table', {
        ajax: { url: @json(route('console.content.stories')) },
        order: [[0, 'desc']],
        columns: [
            { data: 'title_label', name: 'stories.title' },
            { data: 'channel_name', name: 'channel.name', orderable: false },
            { data: 'price_label', name: 'stories.price' },
            { data: 'actions', orderable: false, searchable: false, className: 'text-right' }
        ]
    });
</script>
@endpush
