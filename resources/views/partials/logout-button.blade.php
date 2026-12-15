<form method="POST" action="{{ route('logout') }}" class="{{ $class ?? '' }}">
    @csrf
    <button type="submit" class="{{ $button ?? 'text-sm font-semibold text-red-600 hover:text-red-700 px-3 py-1.5' }}">Keluar</button>
</form>
