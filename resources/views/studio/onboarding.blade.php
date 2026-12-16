@extends('layouts.public')

@section('content')
<main class="min-h-[70vh] grid place-items-center px-4 py-12">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-ink-100 p-8">
        <p class="text-xs font-semibold tracking-[.2em] text-gold-600">STUDIO PENULIS</p>
        <h1 class="font-display text-3xl font-semibold mt-2">Jadilah penulis GOBIO</h1>
        <p class="text-sm text-ink-500 mt-3 leading-relaxed">Akun Anda sekarang pembaca. Aktifkan studio untuk membuat kanal, menulis episode, dan menerima bagian penjualan. Membaca dan wallet tetap bisa dipakai.</p>
        <ul class="mt-5 text-sm text-ink-600 space-y-2 list-disc pl-5">
            <li>Buat kanal dan serial nonfiksi</li>
            <li>Kirim episode ke editor sebelum terbit</li>
            <li>Pencairan setelah masa tahan selesai</li>
        </ul>
        <form method="POST" action="{{ route('studio.activate') }}" class="mt-6 space-y-4">
            @csrf
            @include('partials.responsibility-checkbox')
            <button class="w-full bg-ink-900 text-white rounded-lg py-2.5 text-sm font-semibold">Daftar jadi penulis</button>
        </form>
        <a href="{{ route('home') }}" class="block text-center text-sm text-ink-400 mt-4">Kembali membaca</a>
    </div>
</main>
@endsection
