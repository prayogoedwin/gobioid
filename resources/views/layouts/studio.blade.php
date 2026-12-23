<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Penulis' }} — GOBIO</title>
    @include('partials.favicon')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>tailwind.config={theme:{extend:{colors:{ink:{50:'#F3F5F9',100:'#E4E8F0',400:'#6B7A99',800:'#1B2436',900:'#111827'},gold:{400:'#D69E36',600:'#94661C'},paper:'#FAF7F1'},fontFamily:{display:['Fraunces','serif'],sans:['Inter','sans-serif']}}}}</script>
    <style>
        summary::-webkit-details-marker{display:none}[x-cloak]{display:none!important}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .note-editable ul,.episode-body ul{list-style:disc;padding-left:1.35rem;margin:0 0 1.1em}
        .note-editable ol,.episode-body ol{list-style:decimal;padding-left:1.35rem;margin:0 0 1.1em}
        .note-editable li,.episode-body li{margin:.2em 0}
    </style>
    @stack('styles')
</head>
<body class="bg-ink-50/50 text-ink-800 font-sans">
<div class="flex min-h-screen">
    <aside class="w-60 shrink-0 bg-white border-r border-ink-100 hidden md:flex flex-col">
        <a href="{{ route('home') }}" class="h-16 px-5 flex items-center gap-2 border-b border-ink-100"><img src="{{ asset('images/gobio-logo.png') }}" alt="Logo GOBIO Media Indonesia" class="h-10 w-10 object-contain"><span class="font-display text-xl font-bold">GOBIO</span><span class="text-[10px] font-semibold tracking-[.2em] text-gold-600">PENULIS</span></a>
        <nav class="p-3 space-y-1 text-sm flex-1">
            @foreach (['studio.dashboard' => 'Ringkasan', 'studio.profile' => 'Profil', 'studio.channels' => 'Kanal', 'studio.stories' => 'Serial', 'studio.episodes' => 'Episode', 'studio.earnings' => 'Pendapatan'] as $route => $label)
                <a href="{{ route($route) }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs($route) ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-50' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="m-3 space-y-2">
            <a href="{{ route('home') }}" class="block text-xs text-center text-ink-500 border border-ink-100 rounded-lg py-2">← Mode baca</a>
            @include('partials.logout-button', ['button' => 'w-full text-xs font-semibold text-red-600 border border-red-100 rounded-lg py-2 hover:bg-red-50'])
        </div>
    </aside>
    <div class="flex-1 min-w-0">
        <nav class="md:hidden bg-white border-b border-ink-100 px-3 py-2 flex gap-2 overflow-x-auto text-sm">
            @foreach (['studio.dashboard' => 'Ringkasan', 'studio.profile' => 'Profil', 'studio.channels' => 'Kanal', 'studio.stories' => 'Serial', 'studio.episodes' => 'Episode', 'studio.earnings' => 'Pendapatan'] as $route => $label)
                <a href="{{ route($route) }}" class="shrink-0 px-3 py-1.5 rounded-full {{ request()->routeIs($route) ? 'bg-ink-900 text-white' : 'bg-ink-50' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="h-16 bg-white border-b border-ink-100 px-6 flex items-center">
            <div class="font-semibold">{{ auth()->user()->penName() }}</div>
            <div class="ml-2 text-xs text-ink-400">Penulis</div>
            <div class="ml-auto flex items-center gap-3">
                @include('partials.notification-bell')
                @include('partials.logout-button', ['button' => 'text-sm font-semibold text-red-600 hover:text-red-700'])
            </div>
        </div>
        <div class="p-6 max-w-6xl">
            @if (session('status'))<div class="mb-4 text-sm bg-ink-900 text-white inline-block px-4 py-2 rounded-full">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="mb-4 text-sm bg-red-50 text-red-700 px-4 py-3 rounded-xl">{{ $errors->first() }}</div>@endif
            @yield('content')
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
