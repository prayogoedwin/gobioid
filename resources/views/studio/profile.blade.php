@extends('layouts.studio')
@section('content')
<h1 class="font-display text-2xl font-semibold">Profil Penulis</h1>
<form method="POST" action="{{ route('studio.profile.update') }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-ink-100 p-6 mt-5 space-y-4 text-sm max-w-2xl">
    @csrf @method('PUT')
    <label class="block">Nama pena<input name="pen_name" value="{{ old('pen_name', $profile->pen_name) }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <label class="block">Bio<textarea name="bio" rows="3" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">{{ old('bio', $profile->bio) }}</textarea></label>
    <label class="block">Asal provinsi
        <select name="province" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2">
            <option value="">Pilih provinsi</option>
            @foreach ($provinces as $province)
                <option value="{{ $province }}" @selected(old('province', $profile->province) === $province)>{{ $province }}</option>
            @endforeach
        </select>
    </label>
    <label class="block">Foto
        @if ($profile->photoUrl())
            <img src="{{ $profile->photoUrl() }}" alt="Foto {{ $profile->pen_name }}" class="mt-2 mb-2 h-20 w-20 rounded-full object-cover">
        @endif
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="mt-1 w-full text-sm">
    </label>
    <label class="block">Nomor HP<input name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="08…" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    <div class="grid sm:grid-cols-3 gap-3">
        <label class="block">Bank<input name="bank_name" value="{{ old('bank_name', $profile->bank_name) }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">No. rekening<input name="account_number" placeholder="{{ $profile->account_number ? '•••• tersimpan' : '' }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
        <label class="block">Atas nama<input name="account_holder" value="{{ old('account_holder', $profile->account_holder) }}" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"></label>
    </div>
    <p class="text-xs text-ink-400">Rekening dipakai untuk pencairan. Nomor yang sudah tersimpan tidak ditampilkan utuh. Kosongkan jika tidak diubah.</p>
    <p class="text-xs">Tersimpan: {{ $profile->maskedAccount() }}</p>
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan</button>
</form>
@endsection
