@extends('layouts.public')

@section('content')
<main class="min-h-[70vh] grid place-items-center px-4 py-12">
    <div class="w-full max-w-md bg-white rounded-2xl border border-ink-100 p-8">
        <h1 class="font-display text-3xl font-semibold">Masuk</h1>
        <p class="text-sm text-ink-500 mt-1">Lanjutkan membaca kisah favorit Anda.</p>
        <form method="POST" action="{{ route('login') }}" class="space-y-3 mt-6">
            @csrf
            <input name="email" type="email" value="{{ old('email') }}" required placeholder="Email" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            <input name="password" type="password" required placeholder="Kata sandi" class="w-full border border-ink-100 rounded-lg px-4 py-2.5 text-sm">
            <label class="flex items-center gap-2 text-xs text-ink-500"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button class="w-full bg-ink-900 text-white rounded-lg py-2.5 text-sm font-semibold">Masuk</button>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="block text-center text-xs text-ink-400">Lupa kata sandi?</a>
            @endif
        </form>
        <p class="text-sm text-center mt-6 text-ink-500">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-gold-600">Daftar</a></p>
    </div>
</main>
@endsection
