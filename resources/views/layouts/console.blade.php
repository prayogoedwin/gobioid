<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Admin' }} — GOBIO</title>
    @include('partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>tailwind.config={theme:{extend:{colors:{ink:{50:'#F3F5F9',100:'#E4E8F0',200:'#C6CEDD',400:'#6B7A99',700:'#28334B',800:'#1B2436',900:'#111827'},gold:{300:'#E4B85F',400:'#D69E36'},paper:'#FAF7F1'},fontFamily:{display:['Fraunces','serif'],sans:['Inter','sans-serif']}}}}</script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .dt-wrap { background:#fff; border:1px solid #E4E8F0; border-radius:1rem; padding:1rem; overflow:auto; }
        table.dataTable { width:100% !important; border-collapse:separate; border-spacing:0; font-size:.875rem; }
        table.dataTable thead th { text-align:left; font-size:.7rem; letter-spacing:.04em; text-transform:uppercase; color:#6B7A99; font-weight:600; padding:.75rem 1rem; background:#FAF7F1; border-bottom:1px solid #E4E8F0; }
        table.dataTable tbody td { padding:.85rem 1rem; border-bottom:1px solid #F3F5F9; vertical-align:middle; }
        table.dataTable tbody tr:hover td { background:#FAF7F1; }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { font-size:.8rem; color:#6B7A99; padding:.5rem 0; }
        .dataTables_wrapper .dataTables_filter input, .dataTables_wrapper .dataTables_length select, .dt-input { border:1px solid #E4E8F0; border-radius:.5rem; padding:.4rem .7rem; background:#fff; }
        .dataTables_wrapper .dataTables_paginate .paginate_button { border-radius:.5rem !important; padding:.35rem .7rem !important; margin:0 2px !important; border:1px solid #E4E8F0 !important; background:#fff !important; color:#28334B !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background:#111827 !important; color:#fff !important; border-color:#111827 !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover { background:#FAF7F1 !important; color:#111827 !important; }
        .dataTables_processing { background:#fff !important; border-radius:.75rem; }
        .dt-actions { display:flex; flex-wrap:wrap; gap:.35rem; justify-content:flex-end; align-items:center; }
        .dt-btn { display:inline-flex; align-items:center; border:1px solid #E4E8F0; background:#fff; color:#28334B; font-size:.7rem; font-weight:600; border-radius:.5rem; padding:.3rem .6rem; }
        .dt-btn:hover { border-color:#D69E36; }
        .dt-btn-warn { color:#94661C; border-color:#F7EACC; background:#FCF7EC; }
        .dt-btn-danger { color:#b91c1c; border-color:#fecaca; background:#fef2f2; }
        .dt-badge { display:inline-block; font-size:.65rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:.2rem .5rem; border-radius:999px; }
        .dt-badge-ok { background:#ecfdf5; color:#047857; }
        .dt-badge-warn { background:#fff7ed; color:#c2410c; }
        .dt-badge-danger { background:#fef2f2; color:#b91c1c; }
        summary::-webkit-details-marker{display:none}
        .sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .episode-body p{margin:0 0 1.1em}
        .episode-body h2,.episode-body h3,.episode-body h4{font-family:Fraunces,serif;font-weight:600;margin:1.4em 0 .5em;line-height:1.25}
        .episode-body h2{font-size:1.5rem}
        .episode-body ul,.episode-body ol,.note-editable ul,.note-editable ol{padding-left:1.35rem;margin:0 0 1.1em}
        .episode-body ul,.note-editable ul{list-style:disc}
        .episode-body ol,.note-editable ol{list-style:decimal}
        .episode-body a{color:#94661C;text-decoration:underline}
        .episode-body img{display:block;max-width:100%;height:auto;border-radius:.5rem;margin:1rem 0}
    </style>
    @stack('styles')
</head>
<body class="bg-ink-50/60 text-ink-800 font-sans">
@php
    $user = auth()->user();
    $menu = ['Umum' => ['console.dashboard' => 'Dashboard']];
    if ($user->hasPermission('manage-editorial')) { $menu['Konten']['console.editorial'] = 'Antrean Editorial'; }
    if ($user->hasPermission('manage-content')) { $menu['Konten']['console.content'] = 'Kanal & Serial'; }
    if ($user->hasPermission('manage-users')) { $menu['Pengguna']['console.members'] = 'Pengguna'; }
    if ($user->hasPermission('view-roles')) { $menu['Pengguna']['roles.index'] = 'Role'; }
    if ($user->hasPermission('view-permissions')) { $menu['Pengguna']['permissions.index'] = 'Permission'; }
    if ($user->hasPermission('manage-finance')) {
        $menu['Keuangan']['console.payments'] = 'Pembayaran';
        $menu['Keuangan']['console.payouts'] = 'Pencairan';
    }
    if ($user->hasPermission('manage-settings')) { $menu['Sistem']['console.settings'] = 'Konfigurasi'; }
    if (\App\Support\GobioRoles::isSuperAdmin($user)) {
        $menu['Sistem']['console.mail'] = 'Email SMTP';
        $menu['Sistem']['console.mayar'] = 'Mayar';
        $menu['Sistem']['console.logs'] = 'Log aksi';
    }
@endphp
<div class="flex min-h-screen">
    <aside class="w-64 shrink-0 bg-ink-900 text-ink-200 hidden md:flex flex-col">
        <a href="{{ route('home') }}" class="h-16 px-5 flex items-center gap-2 border-b border-ink-800"><img src="{{ asset('images/gobio-logo.png') }}" alt="Logo GOBIO Media Indonesia" class="h-10 w-10 object-contain"><span class="font-display text-xl font-bold text-white">GOBIO</span><span class="text-[10px] font-semibold tracking-[.2em] text-gold-300">ADMIN</span></a>
        <nav class="p-3 text-sm flex-1">
            @foreach ($menu as $group => $links)
                @if ($links)
                    <div class="px-3 pt-4 pb-1 text-[10px] font-semibold tracking-wider text-ink-400">{{ strtoupper($group) }}</div>
                    @foreach ($links as $route => $label)
                        <a href="{{ route($route) }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs($route) || ($route === 'roles.index' && request()->routeIs('roles.*')) || ($route === 'permissions.index' && request()->routeIs('permissions.*')) || ($route === 'console.members' && request()->routeIs('console.members*')) || ($route === 'console.mail' && request()->routeIs('console.mail*')) || ($route === 'console.logs' && request()->routeIs('console.logs*')) ? 'bg-ink-700 text-white' : 'hover:bg-ink-800' }}">{{ $label }}</a>
                    @endforeach
                @endif
            @endforeach
        </nav>
    </aside>
    <div class="flex-1 min-w-0">
        <nav class="md:hidden bg-ink-900 text-ink-100 px-3 py-2 flex gap-2 overflow-x-auto text-sm">
            @foreach ($menu as $links)
                @foreach ($links as $route => $label)
                    <a href="{{ route($route) }}" class="shrink-0 px-3 py-1.5 rounded-full {{ request()->routeIs($route) || ($route === 'roles.index' && request()->routeIs('roles.*')) || ($route === 'permissions.index' && request()->routeIs('permissions.*')) || ($route === 'console.members' && request()->routeIs('console.members*')) || ($route === 'console.mail' && request()->routeIs('console.mail*')) || ($route === 'console.logs' && request()->routeIs('console.logs*')) ? 'bg-white text-ink-900' : 'bg-ink-800' }}">{{ $label }}</a>
                @endforeach
            @endforeach
        </nav>
        <div class="h-16 bg-white border-b border-ink-100 px-6 flex items-center">
            <div class="font-semibold">{{ $user->name }}</div>
            <div class="ml-2 text-xs text-ink-400">{{ $user->roles->pluck('name')->map(fn ($name) => \App\Support\GobioRoles::label($name))->join(', ') }}</div>
            <div class="ml-auto flex items-center gap-3">
                @include('partials.notification-bell')
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-sm text-ink-500 hover:text-ink-900">Keluar</button></form>
            </div>
        </div>
        <div class="p-6">
            @if (session('status'))<div class="mb-4 text-sm bg-ink-900 text-white inline-block px-4 py-2 rounded-full">{{ session('status') }}</div>@endif
            @if ($errors->any())<div class="mb-4 text-sm bg-red-50 text-red-700 px-4 py-3 rounded-xl">{{ $errors->first() }}</div>@endif
            @yield('content')
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
    window.gobioTable = function (selector, options) {
        return $(selector).DataTable(Object.assign({
            processing: true,
            serverSide: true,
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100],
            order: [[0, 'desc']],
            language: {
                search: 'Cari:',
                lengthMenu: 'Tampil _MENU_',
                info: 'Menampilkan _START_–_END_ dari _TOTAL_',
                infoEmpty: 'Tidak ada data',
                infoFiltered: '(dari _MAX_ total)',
                zeroRecords: 'Tidak ada data yang cocok',
                emptyTable: 'Belum ada data',
                processing: 'Memuat…',
                paginate: { previous: 'Sebelumnya', next: 'Berikutnya' }
            }
        }, options));
    };
</script>
@stack('scripts')
</body>
</html>
