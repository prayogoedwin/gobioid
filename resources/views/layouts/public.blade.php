<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'GOBIO Story' }}</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,500;1,400&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: {
            colors: {
                ink: { 50:'#F3F5F9',100:'#E4E8F0',200:'#C6CEDD',300:'#9AA6BF',400:'#6B7A99',500:'#4A5878',600:'#36435F',700:'#28334B',800:'#1B2436',900:'#111827' },
                gold:{ 50:'#FCF7EC',100:'#F7EACC',200:'#EFD397',300:'#E4B85F',400:'#D69E36',500:'#B98224',600:'#94661C',700:'#704D17' },
                paper:'#FAF7F1'
            },
            fontFamily: { display:['Fraunces','serif'], sans:['Inter','sans-serif'], read:['Lora','serif'] }
        } } }
    </script>
    <style>
        body{font-family:Inter,sans-serif}
        .scroll-x{scrollbar-width:none}.scroll-x::-webkit-scrollbar{display:none}
        .cover{position:relative;overflow:hidden}
        .cover::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,0,0,.18) 0,rgba(0,0,0,0) 8%,rgba(255,255,255,.06) 9%,rgba(0,0,0,0) 12%)}
        .fade-lock{-webkit-mask-image:linear-gradient(#000 35%,transparent);mask-image:linear-gradient(#000 35%,transparent)}
        summary::-webkit-details-marker{display:none}
        .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .episode-body p{margin:0 0 1.1em}
        .episode-body h2,.episode-body h3,.episode-body h4{font-family:Fraunces,serif;font-weight:600;margin:1.4em 0 .5em;line-height:1.25}
        .episode-body h2{font-size:1.6rem}
        .episode-body h3{font-size:1.3rem}
        .episode-body ul,.episode-body ol{padding-left:1.35rem;margin:0 0 1.1em}
        .episode-body ul{list-style:disc}
        .episode-body ol{list-style:decimal}
        .episode-body li{margin:.2em 0}
        .episode-body blockquote{border-left:3px solid #D69E36;padding-left:1rem;margin:0 0 1.1em;color:#4A5878}
        .episode-body a{color:#94661C;text-decoration:underline}
        .episode-body img{display:block;max-width:100%;height:auto;border-radius:.5rem;margin:1rem 0}
        .episode-body img[style*="float:left"],.episode-body img[style*="float: left"]{margin:0 1rem .75rem 0}
        .episode-body img[style*="float:right"],.episode-body img[style*="float: right"]{margin:0 0 .75rem 1rem}
        .episode-body hr{border:0;border-top:1px solid #E4E8F0;margin:1.5em 0}
    </style>
</head>
<body class="bg-paper text-ink-800 antialiased">
    <header class="bg-paper/95 backdrop-blur border-b border-ink-100 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center gap-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                <img src="{{ asset('images/gobio-logo.png') }}" alt="Logo GOBIO Media Indonesia" class="h-11 w-11 object-contain">
                <span class="hidden sm:flex items-baseline gap-1.5">
                    <span class="font-display text-2xl font-bold text-ink-900">GOBIO</span>
                    <span class="text-[10px] font-semibold tracking-[.2em] text-gold-600">STORY</span>
                </span>
            </a>
            <nav class="hidden md:flex items-center gap-5 text-sm font-medium text-ink-600">
                <a href="{{ route('home') }}" class="hover:text-ink-900">Beranda</a>
                <a href="{{ route('explore', absolute: false) }}" class="hover:text-ink-900">Jelajah</a>
                <a href="{{ route('writers.index') }}" class="hover:text-ink-900">Penulis</a>
                <a href="{{ route('contact') }}" class="hover:text-ink-900">Kontak</a>
                @auth
                    <a href="{{ route('library.index') }}" class="hover:text-ink-900">Pustaka</a>
                    <a href="{{ route('wallet.index') }}" class="hover:text-ink-900">Wallet</a>
                    @if (auth()->user()->isWriter())
                        <a href="{{ route('studio.dashboard') }}" class="hover:text-ink-900">Studio</a>
                    @endif
                    @if (auth()->user()->isStaff())
                        <a href="{{ route('console.dashboard') }}" class="hover:text-ink-900">Konsol</a>
                    @endif
                @else
                    <a href="{{ route('explore', absolute: false) }}#kategori" class="hover:text-ink-900">Kategori</a>
                @endauth
            </nav>
            <form method="GET" action="{{ route('explore', absolute: false) }}" class="flex-1 hidden md:block max-w-sm">
                <input name="q" value="{{ request('q') }}" placeholder="Cari judul, penulis, kata kunci…" class="w-full bg-white border border-ink-100 rounded-full px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gold-300">
            </form>
            <div class="ml-auto flex items-center gap-2">
                @auth
                    <a href="{{ route('wallet.index') }}" class="hidden sm:flex items-center gap-1.5 bg-gold-50 border border-gold-200 text-gold-700 rounded-full px-3 py-1.5 text-sm font-semibold">@rp(auth()->user()->balance())</a>
                    @include('partials.notification-bell')
                    @if (! auth()->user()->isWriter())
                        <a href="{{ route('studio.dashboard') }}" class="hidden sm:inline text-sm font-semibold px-3 py-1.5 rounded-full border border-ink-200 hover:border-gold-400">Daftar jadi penulis</a>
                    @endif
                    @include('partials.logout-button', [
                        'button' => 'text-sm font-semibold text-red-600 hover:bg-red-50 rounded-full px-3 py-1.5',
                    ])
                    <details class="relative">
                        <summary class="list-none cursor-pointer w-9 h-9 rounded-full bg-ink-800 text-white font-semibold text-sm grid place-items-center">{{ \Illuminate\Support\Str::of(auth()->user()->name)->substr(0, 1) }}</summary>
                        <div class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-ink-100 py-1 text-sm z-50">
                            <div class="px-4 py-2 border-b border-ink-50">
                                <div class="font-semibold">{{ auth()->user()->name }}</div>
                                <div class="text-xs text-ink-400">{{ auth()->user()->isWriter() ? 'Penulis' : 'Pembaca' }}</div>
                            </div>
                            <a href="{{ route('wallet.index') }}" class="block px-4 py-2 hover:bg-ink-50">Wallet</a>
                            <a href="{{ route('library.index') }}" class="block px-4 py-2 hover:bg-ink-50">Pustaka Saya</a>
                            @if (auth()->user()->isWriter())
                                <a href="{{ route('studio.dashboard') }}" class="block px-4 py-2 hover:bg-ink-50">Studio Penulis</a>
                            @else
                                <a href="{{ route('studio.dashboard') }}" class="block px-4 py-2 hover:bg-ink-50">Daftar jadi penulis</a>
                            @endif
                            @if (auth()->user()->isStaff())
                                <a href="{{ route('console.dashboard') }}" class="block px-4 py-2 hover:bg-ink-50">Konsol Admin</a>
                            @endif
                            @include('partials.logout-button', ['button' => 'w-full text-left px-4 py-2 hover:bg-ink-50 text-red-600'])
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium px-4 py-2">Masuk</a>
                    <a href="{{ route('register') }}" class="text-sm font-semibold px-4 py-2 rounded-full bg-ink-900 text-white">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="max-w-7xl mx-auto px-4 pt-4"><div class="bg-ink-900 text-white text-sm px-4 py-2 rounded-full inline-block">{{ session('status') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="max-w-7xl mx-auto px-4 pt-4"><div class="bg-red-50 text-red-700 text-sm px-4 py-3 rounded-xl">{{ $errors->first() }}</div></div>
    @endif

    @yield('content')

    <footer class="bg-ink-900 text-ink-300 mt-16">
        <div class="max-w-7xl mx-auto px-4 py-10 grid md:grid-cols-4 gap-8 text-sm">
            <div>
                <div class="flex items-center gap-2">
                    <img src="{{ asset('images/gobio-logo.png') }}" alt="Logo GOBIO Media Indonesia" class="h-12 w-12 object-contain">
                    <div class="font-display text-2xl text-white font-bold">GOBIO <span class="text-xs tracking-[.2em] text-gold-300 font-sans">STORY</span></div>
                </div>
                <p class="mt-2 text-xs leading-relaxed">Platform cerita nonfiksi berseri. Kisah nyata, ditulis bab demi bab.</p>
            </div>
            <div>
                <div class="text-white font-semibold mb-2">Jelajah</div>
                <a class="block text-xs" href="{{ route('explore', absolute: false) }}">Cerita</a>
                <a class="block text-xs mt-1" href="{{ route('writers.index') }}">Penulis</a>
                <a class="block text-xs mt-1" href="{{ route('explore', absolute: false) }}#kategori">Kategori</a>
                <a class="block text-xs mt-1" href="https://gobio.web.id" target="_blank" rel="noopener noreferrer">Jasa Pembuatan Buku Biografi</a>
                <a class="block text-xs mt-1" href="{{ route('contact') }}">Kontak</a>
            </div>
            <div>
                <div class="text-white font-semibold mb-2">Penulis</div>
                @auth
                    @if (auth()->user()->isWriter())
                        <a class="block text-xs" href="{{ route('studio.dashboard') }}">Studio penulis</a>
                    @else
                        <a class="block text-xs" href="{{ route('studio.dashboard') }}">Daftar jadi penulis</a>
                    @endif
                @else
                    <a class="block text-xs" href="{{ route('register') }}">Daftar akun</a>
                @endauth
            </div>
            <div>
                <div class="text-white font-semibold mb-2">Akun</div>
                @auth
                    @include('partials.logout-button', ['button' => 'text-xs text-red-400 hover:text-white'])
                @else
                    <a class="block text-xs" href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </div>
        <div class="border-t border-ink-800 text-center text-xs py-4">GOBIO © {{ date('Y') }}</div>
    </footer>

    <nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-ink-100 grid {{ auth()->check() ? 'grid-cols-7' : 'grid-cols-6' }} text-[10px] z-40">
        <a href="{{ route('home') }}" class="flex flex-col items-center py-2 text-ink-500">Beranda</a>
        <a href="{{ route('explore', absolute: false) }}" class="flex flex-col items-center py-2 text-ink-500">Jelajah</a>
        <a href="{{ route('writers.index') }}" class="flex flex-col items-center py-2 text-ink-500">Penulis</a>
        <a href="{{ route('contact') }}" class="flex flex-col items-center py-2 text-ink-500">Kontak</a>
        @auth
            <a href="{{ route('library.index') }}" class="flex flex-col items-center py-2 text-ink-500">Pustaka</a>
            @if (auth()->user()->isWriter())
                <a href="{{ route('studio.dashboard') }}" class="flex flex-col items-center py-2 text-ink-500">Studio</a>
            @else
                <a href="{{ route('studio.dashboard') }}" class="flex flex-col items-center py-2 text-ink-500">Jadi penulis</a>
            @endif
            <a href="{{ route('wallet.index') }}" class="flex flex-col items-center py-2 text-ink-500">Wallet</a>
        @else
            <a href="{{ route('login') }}" class="flex flex-col items-center py-2 text-ink-500">Masuk</a>
            <a href="{{ route('register') }}" class="flex flex-col items-center py-2 text-ink-500">Daftar</a>
        @endauth
    </nav>
</body>
</html>
