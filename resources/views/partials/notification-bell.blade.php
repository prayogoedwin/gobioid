@auth
    @php
        $unread = (int) ($unreadNotifications ?? 0);
        $items = $recentNotifications ?? collect();
    @endphp
    <details class="relative">
        <summary class="list-none cursor-pointer relative w-9 h-9 rounded-full border border-ink-100 bg-white grid place-items-center text-ink-600 hover:border-gold-400">
            <span class="sr-only">Notifikasi</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-4 h-4"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
            @if ($unread > 0)
                <span class="absolute -top-1 -right-1 min-w-[1.1rem] h-4 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold grid place-items-center">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </summary>
        <div class="absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-ink-100 z-50 overflow-hidden">
            <div class="px-4 py-2.5 border-b border-ink-50 flex items-center justify-between">
                <div class="text-sm font-semibold">Notifikasi</div>
                @if ($unread > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="text-[11px] font-semibold text-gold-600">Tandai dibaca</button>
                    </form>
                @endif
            </div>
            <div class="max-h-80 overflow-y-auto">
                @forelse ($items as $item)
                    <a href="{{ route('notifications.read', $item->id) }}" class="block px-4 py-3 text-sm border-b border-ink-50 hover:bg-ink-50 {{ $item->read_at ? 'text-ink-500' : 'text-ink-800' }}">
                        <div class="font-semibold">{{ $item->data['title'] ?? 'Pemberitahuan' }}</div>
                        <div class="text-xs text-ink-400 mt-0.5 line-clamp-2">{{ $item->data['body'] ?? '' }}</div>
                        <div class="text-[10px] text-ink-300 mt-1">{{ $item->created_at?->diffForHumans() }}</div>
                    </a>
                @empty
                    <div class="px-4 py-6 text-xs text-ink-400 text-center">Belum ada notifikasi.</div>
                @endforelse
            </div>
            <a href="{{ route('notifications.index') }}" class="block text-center text-xs font-semibold py-2.5 hover:bg-ink-50">Lihat semua</a>
        </div>
    </details>
@endauth
