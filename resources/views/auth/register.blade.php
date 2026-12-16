@extends('layouts.public')

@section('content')
<main class="min-h-[70vh] grid place-items-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl border border-ink-100 p-8">
        <h1 class="font-display text-3xl font-semibold">Buat akun</h1>
        <p class="text-sm text-ink-500 mt-1">Akun baru langsung jadi pembaca. Jadi penulis bisa dari dalam aplikasi kapan saja.</p>
        <form method="POST" action="{{ route('register') }}" class="space-y-3 mt-6">
            @csrf
            <input name="name" value="{{ old('name') }}" required placeholder="Nama lengkap" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            <input name="email" type="email" value="{{ old('email') }}" required placeholder="Email" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            <input name="phone" value="{{ old('phone') }}" placeholder="Nomor HP (opsional)" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            <input name="password" type="password" required placeholder="Kata sandi" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            <input name="password_confirmation" type="password" required placeholder="Ulangi kata sandi" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            @include('partials.responsibility-checkbox')
            <button class="w-full bg-ink-900 text-white rounded-lg py-2.5 text-sm font-semibold">Daftar</button>
        </form>
        <p class="text-sm text-center mt-6 text-ink-500">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-gold-600">Masuk</a></p>
    </div>
</main>
@endsection
