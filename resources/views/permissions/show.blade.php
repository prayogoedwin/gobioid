@extends('layouts.console')
@section('content')
<a href="{{ route('permissions.index') }}" class="text-sm text-ink-400 hover:text-ink-800">← Permission</a>
<div class="flex items-center justify-between mt-2">
    <h1 class="font-display text-2xl font-semibold">{{ $permission->name }}</h1>
    @if (auth()->user()->hasPermission('edit-permissions'))
        <a href="{{ route('permissions.edit', $permission) }}" class="bg-ink-900 text-white rounded-lg px-4 py-2 text-sm font-semibold">Edit</a>
    @endif
</div>
<div class="bg-white rounded-2xl border border-ink-100 p-6 mt-5 max-w-xl space-y-4 text-sm">
    <div>
        <div class="text-xs text-ink-400 uppercase tracking-wide mb-2">Dipakai role ({{ $permission->roles->count() }})</div>
        <div class="flex flex-wrap gap-2">
            @forelse ($permission->roles as $role)
                <span class="dt-badge dt-badge-ok">{{ \App\Support\GobioRoles::label($role->name) }}</span>
            @empty
                <span class="text-ink-400">Belum dipakai role mana pun.</span>
            @endforelse
        </div>
    </div>
</div>
@endsection
