@php
    $shareText = $shareTitle.' — '.$story->channel->authorName();
    $shareLinks = [
        'WhatsApp' => 'https://wa.me/?text='.rawurlencode($shareText."\n".$shareUrl),
        'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($shareUrl),
        'X (Twitter)' => 'https://twitter.com/intent/tweet?text='.rawurlencode($shareText).'&url='.rawurlencode($shareUrl),
        'Telegram' => 'https://t.me/share/url?url='.rawurlencode($shareUrl).'&text='.rawurlencode($shareText),
    ];
@endphp
<div class="relative flex gap-3">
    <form method="POST" action="{{ route('stories.like', $story) }}" data-like>
        @csrf
        <button aria-pressed="{{ $liked ? 'true' : 'false' }}" aria-label="Suka serial ini" class="group flex items-center gap-2 border border-ink-200 hover:border-gold-400 px-4 py-2.5 rounded-full text-sm font-semibold">
            <svg viewBox="0 0 24 24" aria-hidden="true" class="w-5 h-5 fill-none stroke-current group-aria-pressed:fill-red-500 group-aria-pressed:stroke-red-500" stroke-width="2" stroke-linejoin="round"><path d="M12 20.5S3.5 15.6 3.5 9.4A4.9 4.9 0 0 1 12 6.1a4.9 4.9 0 0 1 8.5 3.3c0 6.2-8.5 11.1-8.5 11.1Z"/></svg>
            <span>Suka</span>
            <span data-like-count>{{ number_format($story->likes_count, 0, ',', '.') }}</span>
        </button>
    </form>
    <details data-share data-title="{{ $shareText }}" data-url="{{ $shareUrl }}">
        <summary class="list-none cursor-pointer flex items-center gap-2 border border-ink-200 hover:border-gold-400 px-4 py-2.5 rounded-full text-sm font-semibold">
            <svg viewBox="0 0 24 24" aria-hidden="true" class="w-5 h-5 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4m0 0L8 8m4-4 4 4M5 13v6h14v-6"/></svg>
            Bagikan
        </summary>
        <div class="absolute left-0 top-full mt-2 w-48 bg-white rounded-xl shadow-lg border border-ink-100 py-1 text-sm z-20">
            @foreach ($shareLinks as $label => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="block px-4 py-2 hover:bg-ink-50">{{ $label }}</a>
            @endforeach
            <button type="button" data-copy class="w-full text-left px-4 py-2 hover:bg-ink-50 border-t border-ink-50">Salin tautan</button>
        </div>
    </details>
</div>
@once
    <script>
        document.querySelectorAll('[data-like]').forEach((form) => {
            const button = form.querySelector('button');
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (button.disabled) return;
                button.disabled = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json' },
                        body: new FormData(form),
                    });
                    if (response.status === 429) return;
                    // Belum masuk atau belum verifikasi: kirim biasa supaya diarahkan ke halaman yang tepat.
                    if (!response.ok) { form.submit(); return; }
                    const data = await response.json();
                    button.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
                    form.querySelector('[data-like-count]').textContent = data.count.toLocaleString('id-ID');
                } catch (error) {
                    form.submit();
                } finally {
                    button.disabled = false;
                }
            });
        });
        document.querySelectorAll('[data-share]').forEach((menu) => {
            const { title, url } = menu.dataset;
            const copy = menu.querySelector('[data-copy]');
            menu.querySelector('summary').addEventListener('click', (event) => {
                if (navigator.share && matchMedia('(pointer: coarse)').matches) {
                    event.preventDefault();
                    navigator.share({ title, text: title, url }).catch((error) => {
                        if (error.name !== 'AbortError') menu.open = true;
                    });
                }
            });
            copy.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(url);
                    copy.textContent = 'Tautan disalin';
                    setTimeout(() => { copy.textContent = 'Salin tautan'; menu.open = false; }, 1500);
                } catch (error) {
                    window.prompt('Salin tautan ini:', url);
                }
            });
            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target)) menu.open = false;
            });
        });
    </script>
@endonce
