@php
    $selected = collect($selectedIds ?? []);
@endphp
<div class="flex justify-between items-center mb-3">
    <span class="text-sm font-medium">Permission</span>
    <button type="button" onclick="toggleAllPermissions()" class="text-xs px-3 py-1 border border-ink-100 rounded-lg">Pilih semua</button>
</div>
<div class="space-y-3">
    @forelse ($groupedPermissions as $resource => $group)
        <div class="border border-ink-100 rounded-xl p-4 bg-ink-50/40">
            <div class="flex justify-between items-center mb-3">
                <h3 class="font-semibold text-sm">{{ $group['name'] }}</h3>
                <button type="button" onclick="toggleGroupPermissions('{{ $resource }}')" class="text-xs px-2 py-1 border border-ink-100 rounded-lg">Pilih</button>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-sm">
                @foreach ($group['permissions'] as $permission)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="permissions[]" value="{{ $permission['id'] }}" data-group="{{ $resource }}" @checked($selected->contains($permission['id']))>
                        <span>{{ $permission['label'] }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @empty
        <p class="text-sm text-ink-400">Belum ada permission.</p>
    @endforelse
</div>
@error('permissions')
    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
@enderror
<script>
    function toggleAllPermissions() {
        const checkboxes = document.querySelectorAll('input[name="permissions[]"]');
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
    }
    function toggleGroupPermissions(group) {
        const checkboxes = document.querySelectorAll('input[data-group="' + group + '"]');
        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
    }
</script>
