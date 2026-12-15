@extends('layouts.public')

@section('content')
<main class="min-h-[70vh] grid place-items-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl border border-ink-100 p-8">
        <h1 class="font-display text-3xl font-semibold">Aktifkan email</h1>
        <p class="text-sm text-ink-500 mt-2">Kami sudah mengirim tautan aktivasi ke <strong class="text-ink-800">{{ auth()->user()->email }}</strong>. Buka kotak masuk, lalu klik tautan itu sebelum memakai GOBIO.</p>

        @if (session('status') === 'verification-link-sent')
            <div class="mt-4 text-sm bg-ink-900 text-white px-4 py-2 rounded-full inline-block">Tautan baru sudah dikirim.</div>
        @endif

        <form method="POST" action="{{ route('verification.store') }}" class="mt-6">
            @csrf
            <button class="w-full bg-ink-900 text-white rounded-lg py-2.5 text-sm font-semibold">Kirim ulang tautan aktivasi</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button class="text-sm font-semibold text-red-600">Keluar</button>
        </form>
    </div>
</main>
@endsection
