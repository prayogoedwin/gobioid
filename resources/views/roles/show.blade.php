@extends('layouts.console')
@section('content')
<a href="{{ route('roles.index') }}" class="text-sm text-ink-400 hover:text-ink-800">← Role</a>
<div class="flex items-center justify-between mt-2">
    <h1 class="font-display text-2xl font-semibold">{{ \App\Support\GobioRoles::label($role->name) }}</h1>
    @if (auth()->user()->hasPermission('edit-roles'))
        <a href="{{ route('roles.edit', $role) }}" class="bg-ink-900 text-white rounded-lg px-4 py-2 text-sm font-semibold">Edit</a>
    @endif
</div>
<div class="bg-white rounded-2xl border border-ink-100 p-6 mt-5 max-w-3xl space-y-5 text-sm">
    <div>
        <div class="text-xs text-ink-400 uppercase tracking-wide">Nama sistem</div>
        <div class="font-mono mt-1">{{ $role->name }}</div>
    </div>
    <div>
        <div class="text-xs text-ink-400 uppercase tracking-wide mb-2">Permission ({{ $role->permissions->count() }})</div>
        <div class="flex flex-wrap gap-2">
            @forelse ($role->permissions as $permission)
                <span class="dt-badge dt-badge-ok">{{ $permission->name }}</span>
            @empty
                <span class="text-ink-400">Belum ada permission.</span>
            @endforelse
        </div>
    </div>
    <div>
        <div class="text-xs text-ink-400 uppercase tracking-wide mb-2">Pengguna ({{ $role->users->count() }})</div>
        <div class="divide-y divide-ink-100 border border-ink-100 rounded-xl">
            @forelse ($role->users as $user)
                <div class="px-4 py-3">
                    <div class="font-medium">{{ $user->name }}</div>
                    <div class="text-ink-400 text-xs">{{ $user->email }}</div>
                </div>
            @empty
                <div class="px-4 py-3 text-ink-400">Belum ada pengguna.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
