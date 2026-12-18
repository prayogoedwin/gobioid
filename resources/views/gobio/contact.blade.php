@extends('layouts.public')
@section('content')
<main class="max-w-5xl mx-auto px-4 py-10 pb-24">
    <p class="text-xs tracking-[.2em] text-gold-600 font-semibold">KONTAK</p>
    <h1 class="font-display text-3xl md:text-4xl font-semibold mt-2">Hubungi Kami</h1>
    <p class="text-ink-500 mt-3 max-w-2xl">Silakan hubungi PT Gobio Media Indonesia melalui data di bawah, atau kirim pesan lewat formulir.</p>

    <div class="grid lg:grid-cols-2 gap-8 mt-10">
        <section class="bg-white border border-ink-100 rounded-2xl p-6 md:p-8">
            <h2 class="font-display text-2xl font-semibold">PT Gobio Media Indonesia</h2>
            <dl class="mt-5 space-y-4 text-sm leading-relaxed">
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-ink-400">Alamat</dt>
                    <dd class="mt-1">Perum Legok Permai Blok F1<br>Tangerang, Banten</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-ink-400">Telepon</dt>
                    <dd class="mt-1"><a href="tel:+6281212224419" class="hover:text-gold-600">0812 1222 4419</a></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-ink-400">Website</dt>
                    <dd class="mt-1"><a href="https://gobio.id" class="hover:text-gold-600">gobio.id</a></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold tracking-wide text-ink-400">Email</dt>
                    <dd class="mt-1"><a href="mailto:{{ $inbox }}" class="hover:text-gold-600">{{ $inbox }}</a></dd>
                </div>
            </dl>
        </section>

        <section class="bg-white border border-ink-100 rounded-2xl p-6 md:p-8">
            <h2 class="font-display text-2xl font-semibold">Formulir Hubungi Kami</h2>
            <p class="text-sm text-ink-500 mt-2">Pesan akan dikirim ke {{ $inbox }}. Balasan kami menuju email yang Anda isi.</p>
            <form method="POST" action="{{ route('contact.store') }}" class="mt-5 space-y-4 text-sm">
                @csrf
                <div>
                    <label for="contact-name" class="block text-xs font-semibold text-ink-500 mb-1">Nama</label>
                    <input id="contact-name" name="name" value="{{ old('name') }}" required maxlength="120" class="w-full border border-ink-100 rounded-lg px-3 py-2.5" placeholder="Nama lengkap">
                </div>
                <div>
                    <label for="contact-email" class="block text-xs font-semibold text-ink-500 mb-1">Email</label>
                    <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="w-full border border-ink-100 rounded-lg px-3 py-2.5" placeholder="email@contoh.com">
                </div>
                <div>
                    <label for="contact-message" class="block text-xs font-semibold text-ink-500 mb-1">Pesan</label>
                    <textarea id="contact-message" name="message" rows="6" required maxlength="5000" class="w-full border border-ink-100 rounded-lg px-3 py-2.5" placeholder="Tulis pesan Anda…">{{ old('message') }}</textarea>
                </div>
                <button class="bg-ink-900 text-white rounded-lg px-5 py-2.5 font-semibold">Kirim pesan</button>
            </form>
        </section>
    </div>
</main>
@endsection
