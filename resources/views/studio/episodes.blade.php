@extends('layouts.studio')
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<style>
    .note-editor.note-frame, .note-editor { border-color:#E4E8F0; border-radius:.5rem; }
    .note-editable { min-height:280px; font-family:Georgia,serif; font-size:16px; line-height:1.75; }
    .note-editable ul { list-style:disc; padding-left:1.35rem; }
    .note-editable ol { list-style:decimal; padding-left:1.35rem; }
    .note-editable img { max-width:100%; height:auto; }
    .note-modal-footer { display:flex; gap:.5rem; justify-content:flex-end; }
</style>
@endpush
@section('content')
<h1 class="font-display text-2xl font-semibold">Episode & Naskah</h1>
@if ($stories->isNotEmpty())
<form method="POST" action="{{ route('studio.episodes.store') }}" class="episode-create bg-white rounded-xl border border-ink-100 p-5 mt-5 grid md:grid-cols-2 gap-3 text-sm">
    @csrf
    <select name="story_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($stories as $story)<option value="{{ $story->id }}" @selected(old('story_id', request('story')) == $story->id)>{{ $story->title }}</option>@endforeach</select>
    <input name="number" type="number" min="1" value="{{ old('number') }}" placeholder="Urutan" class="border border-ink-100 rounded-lg px-3 py-2" required>
    <input name="title" value="{{ old('title') }}" placeholder="Judul episode" class="md:col-span-2 border border-ink-100 rounded-lg px-3 py-2" required>
    <div class="md:col-span-2">
        <textarea name="body" class="episode-editor" rows="12">{!! \App\Support\EpisodeHtml::sanitize((string) old('body')) !!}</textarea>
        <p class="text-xs text-ink-400 mt-2">Tata tulisan seperti di pengolah kata. Gambar bisa diunggah dari komputer atau ditempel lewat tautan. HTML berbahaya dibersihkan otomatis.</p>
    </div>
    <label class="block">Akses episode<select name="access" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"><option value="premium" @selected(old('access') === 'premium')>Ikuti pengaturan serial</option><option value="free" @selected(old('access') === 'free')>Selalu gratis</option></select><span class="block text-xs text-ink-400 mt-1">"Selalu gratis" membuka episode ini walaupun di luar jumlah episode gratis serial.</span></label>
    <input name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" class="border border-ink-100 rounded-lg px-3 py-2">
    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan draf</button>
</form>
@endif
<div class="flex flex-wrap items-center justify-between gap-3 mt-4">
    <div class="flex gap-2 text-xs flex-wrap">
        @foreach (['semua' => 'Semua', 'draft' => 'Draf', 'submitted' => 'Menunggu', 'revision' => 'Revisi', 'published' => 'Terbit', 'rejected' => 'Ditolak'] as $key => $label)
            <a href="{{ route('studio.episodes', ['status' => $key]) }}" class="px-3 py-1.5 rounded-full font-semibold {{ $filter === $key ? 'bg-ink-900 text-white' : 'bg-white border border-ink-100' }}">{{ $label }}</a>
        @endforeach
    </div>
    <form method="GET" class="flex gap-2">
        <input type="hidden" name="status" value="{{ $filter }}">
        <input name="q" value="{{ $search }}" placeholder="Cari episode" class="border border-ink-100 rounded-lg px-3 py-1.5 text-sm bg-white">
        <button class="text-sm font-semibold px-3">Cari</button>
    </form>
</div>
<div class="bg-white rounded-xl border border-ink-100 mt-4 overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-xs text-ink-400 bg-paper"><tr><th class="text-left px-4 py-2">Episode</th><th class="text-left px-4 py-2">Serial</th><th class="text-left px-4 py-2">Status</th><th></th></tr></thead>
        <tbody>
            @forelse ($episodes as $episode)
                <tr class="border-t border-ink-50 align-top">
                    <td class="px-4 py-3" colspan="4">
                        <div class="flex flex-wrap gap-3 justify-between">
                            <div>
                                <b>Ep. {{ $episode->number }} — {{ $episode->title }}</b>
                                <div class="text-xs text-ink-400 mt-0.5">
                                    {{ $episode->story?->title }} · {{ $episode->status->label() }}
                                    @if ($episode->editor)
                                        · Editor {{ $episode->editor->name }}
                                    @endif
                                </div>
                                @if ($episode->editor_note && $episode->status->value === 'revision')<div class="mt-1 text-xs bg-orange-50 text-orange-800 rounded p-2">{{ $episode->editor_note }}</div>@endif
                            </div>
                            <div class="text-right space-y-2">
                                @if (in_array($episode->status->value, ['draft', 'revision'], true))
                                    <form method="POST" action="{{ route('studio.episodes.submit', $episode) }}" class="space-y-2 max-w-xs ml-auto text-left">
                                        @csrf
                                        @include('partials.responsibility-checkbox', ['compact' => true])
                                        <select name="editor_id" class="w-full border border-ink-100 rounded-lg px-2 py-1.5 text-xs">
                                            <option value="">Pilih editor (opsional)</option>
                                            @foreach ($editors as $editor)
                                                <option value="{{ $editor->id }}" @selected((int) old('editor_id', $episode->editor_id) === $editor->id)>{{ $editor->name }}</option>
                                            @endforeach
                                        </select>
                                        <button class="text-xs font-semibold text-gold-600">Kirim ke editor</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        @if (in_array($episode->status->value, ['draft', 'revision'], true))
                            <details class="episode-edit mt-3">
                                <summary class="cursor-pointer text-xs font-semibold text-ink-600">Ubah naskah</summary>
                                <form method="POST" action="{{ route('studio.episodes.update', $episode) }}" class="mt-3 grid md:grid-cols-2 gap-3">
                                    @csrf @method('PUT')
                                    <select name="story_id" class="border border-ink-100 rounded-lg px-3 py-2">@foreach ($stories as $story)<option value="{{ $story->id }}" @selected((int) old('story_id', $episode->story_id) === $story->id)>{{ $story->title }}</option>@endforeach</select>
                                    <input name="number" type="number" min="1" value="{{ old('number', $episode->number) }}" class="border border-ink-100 rounded-lg px-3 py-2" required>
                                    <input name="title" value="{{ old('title', $episode->title) }}" class="md:col-span-2 border border-ink-100 rounded-lg px-3 py-2" required>
                                    <div class="md:col-span-2">
                                        <textarea name="body" class="episode-editor" rows="12">{!! \App\Support\EpisodeHtml::sanitize((string) old('body', $episode->body)) !!}</textarea>
                                    </div>
                                    <label class="block">Akses episode<select name="access" class="mt-1 w-full border border-ink-100 rounded-lg px-3 py-2"><option value="premium" @selected(old('access', $episode->access) === 'premium')>Ikuti pengaturan serial</option><option value="free" @selected(old('access', $episode->access) === 'free')>Selalu gratis</option></select><span class="block text-xs text-ink-400 mt-1">"Selalu gratis" membuka episode ini walaupun di luar jumlah episode gratis serial.</span></label>
                                    <input name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at', optional($episode->scheduled_at)->format('Y-m-d\TH:i')) }}" class="border border-ink-100 rounded-lg px-3 py-2">
                                    <button class="bg-ink-900 text-white rounded-lg px-4 py-2 font-semibold">Simpan draf</button>
                                </form>
                            </details>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-ink-400">Belum ada episode.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@include('partials.pager', ['paginator' => $episodes])
@endsection
@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-id-ID.min.js"></script>
<script>
(function () {
    const uploadUrl = @json(route('studio.episodes.image'));
    const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const options = {
        lang: 'id-ID',
        height: 280,
        disableResizeEditor: true,
        dialogsInBody: true,
        placeholder: 'Tulis naskah di sini. Gambar bisa diunggah atau dari tautan.',
        styleTags: ['p', 'h2', 'h3', 'h4'],
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['insert', ['picture', 'link', 'hr']],
            ['view', ['undo', 'redo', 'fullscreen']]
        ],
        popover: {
            image: [['image', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'floatLeft', 'floatRight', 'floatNone', 'removeMedia']]]
        },
        callbacks: {
            onImageUpload: function (files) {
                const editor = $(this);
                Array.from(files).forEach(function (file) {
                    const data = new FormData();
                    data.append('image', file);
                    fetch(uploadUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: data
                    }).then(function (response) {
                        if (! response.ok) {
                            throw new Error();
                        }
                        return response.json();
                    }).then(function (json) {
                        editor.summernote('insertImage', json.url);
                    }).catch(function () {
                        window.alert('Gagal mengunggah gambar. Gunakan JPG, PNG, WEBP, atau GIF maksimal 2 MB.');
                    });
                });
            }
        }
    };

    function initEditor(textarea) {
        if (! textarea || $(textarea).next('.note-editor').length) {
            return;
        }
        $(textarea).summernote(options);
    }

    document.querySelectorAll('form.episode-create .episode-editor').forEach(initEditor);
    document.querySelectorAll('details.episode-edit').forEach(function (el) {
        el.addEventListener('toggle', function () {
            if (el.open) {
                initEditor(el.querySelector('.episode-editor'));
            }
        });
    });
})();
</script>
@endpush
