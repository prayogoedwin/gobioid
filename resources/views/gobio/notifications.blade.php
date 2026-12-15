@extends(auth()->user()?->isStaff() ? 'layouts.console' : (auth()->user()?->isWriter() ? 'layouts.studio' : 'layouts.public'))
@section('content')
<div class="{{ auth()->user()?->isStaff() || auth()->user()?->isWriter() ? '' : 'max-w-3xl mx-auto px-4 py-10' }}">
    <div class="flex items-center justify-between gap-3 mb-5">
        <div>
            <h1 class="font-display text-2xl font-semibold">Notifikasi</h1>
            <p class="text-sm text-ink-500 mt-1">Pemberitahuan persetujuan, status kanal, dan pencairan.</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-sm font-semibold border border-ink-200 rounded-lg px-3 py-1.5">Tandai semua dibaca</button></form>
    </div>
    <div class="bg-white rounded-xl border border-ink-100 divide-y divide-ink-50">
        @forelse ($notifications as $item)
            <a href="{{ route('notifications.read', $item->id) }}" class="block px-5 py-4 hover:bg-ink-50 {{ $item->read_at ? 'opacity-70' : '' }}">
                <div class="font-semibold text-sm">{{ $item->data['title'] ?? 'Pemberitahuan' }}</div>
                <div class="text-sm text-ink-500 mt-1">{{ $item->data['body'] ?? '' }}</div>
                <div class="text-[11px] text-ink-400 mt-2">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</div>
            </a>
        @empty
            <div class="px-5 py-10 text-sm text-ink-400 text-center">Belum ada notifikasi.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
