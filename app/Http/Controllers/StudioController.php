<?php

namespace App\Http\Controllers;

use App\Enums\EpisodeStatus;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Payout;
use App\Models\RevenueShare;
use App\Models\Story;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AccountProvisioner;
use App\Services\AuditLogger;
use App\Services\EarningsService;
use App\Services\ResponsibilityAcceptanceRecorder;
use App\Support\EpisodeHtml;
use App\Support\GobioRoles;
use App\Support\IndonesiaProvinces;
use App\Support\QuerySearch;
use App\Support\SiteConfig;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudioController extends Controller
{
    public function __construct(
        private AccountProvisioner $accounts,
        private EarningsService $earnings,
        private AuditLogger $audit,
        private ResponsibilityAcceptanceRecorder $responsibility,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $this->accounts->provision($user);

        if (! $user->isWriter()) {
            return view('studio.onboarding');
        }

        return view('studio.dashboard', [
            'channels' => $user->channels()->count(),
            'stories' => Story::query()->whereHas('channel', fn ($query) => $query->where('user_id', $user->id))->count(),
            'subscribers' => Subscription::query()
                ->whereHas('channel', fn ($query) => $query->where('user_id', $user->id))
                ->where('ends_at', '>', now())
                ->count(),
            'reads' => (int) Story::query()->whereHas('channel', fn ($query) => $query->where('user_id', $user->id))->sum('reads_count'),
            'episodes' => Episode::query()
                ->whereHas('story.channel', fn ($query) => $query->where('user_id', $user->id))
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'available' => $this->earnings->availableAmount($user),
            'pending' => $this->earnings->pendingAmount($user),
        ]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $this->responsibility->requireAndRecord(
            $request,
            $request->user(),
            ResponsibilityAcceptanceRecorder::CONTEXT_WRITER,
            $request->user(),
        );
        $this->accounts->activateWriter($request->user());
        $this->audit->log($request->user(), 'Aktifkan penulis', User::class, $request->user()->id, null, 'penulis', null, $request);

        return redirect()->route('studio.dashboard')->with('status', 'Akun penulis aktif. Silakan buat kanal pertama.');
    }

    public function profile(Request $request): View
    {
        $this->requireWriter($request);

        return view('studio.profile', [
            'profile' => $request->user()->authorProfile,
            'provinces' => IndonesiaProvinces::all(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $this->requireWriter($request);
        $user = $request->user();

        $validated = $request->validate([
            'pen_name' => ['required', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'regex:/^08[0-9]{8,13}$/'],
            'bank_name' => ['nullable', 'string', 'max:40'],
            'account_holder' => ['nullable', 'string', 'max:80'],
            'account_number' => ['nullable', 'regex:/^[0-9]{6,30}$/'],
            'province' => ['nullable', 'string', Rule::in(IndonesiaProvinces::all())],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->phone = $validated['phone'] ?? null;
        $user->save();

        $profile = $user->authorProfile;
        $profile->pen_name = trim(strip_tags($validated['pen_name']));
        $profile->bio = trim(strip_tags((string) ($validated['bio'] ?? '')));
        $profile->bank_name = trim(strip_tags((string) ($validated['bank_name'] ?? ''))) ?: null;
        $profile->account_holder = trim(strip_tags((string) ($validated['account_holder'] ?? ''))) ?: null;
        $profile->province = filled($validated['province'] ?? null) ? $validated['province'] : null;

        if ($request->hasFile('photo')) {
            $profile->photo_path = $this->storeAuthorPhoto($request, $profile->photo_path);
        }

        if (filled($validated['account_number'] ?? null)) {
            $profile->account_number = $validated['account_number'];
        }

        $profile->save();
        $this->audit->log($request->user(), 'Ubah profil penulis', User::class, $user->id, null, $profile->pen_name, null, $request);

        return back()->with('status', 'Profil penulis disimpan.');
    }

    public function channels(Request $request): View
    {
        $this->requireWriter($request);

        $channels = $request->user()->channels()->withCount('stories')->orderBy('id')->get();

        return view('studio.channels', [
            'primary' => $channels->first(),
            'limited' => $channels->slice(1),
        ]);
    }

    public function storeChannel(Request $request): RedirectResponse
    {
        $this->requireWriter($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $channel = DB::transaction(function () use ($request, $validated): ?Channel {
            $writer = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            if ($writer->channels()->exists()) {
                return null;
            }

            return Channel::query()->create([
                'user_id' => $writer->id,
                'name' => trim(strip_tags($validated['name'])),
                'slug' => Channel::uniqueSlug($validated['name']),
                'bio' => trim(strip_tags((string) ($validated['bio'] ?? ''))),
                'color' => $validated['color'],
                'status' => 'draft',
            ]);
        });

        if (! $channel) {
            return back()->withErrors(['name' => 'Setiap penulis hanya bisa memiliki satu kanal.']);
        }

        $this->audit->log($request->user(), 'Buat kanal', Channel::class, $channel->id, null, $channel->name, null, $request);

        return back()->with('status', 'Kanal disimpan sebagai draf. Publikasikan setelah siap.');
    }

    public function updateChannel(Request $request, Channel $channel): RedirectResponse
    {
        $this->requireWriter($request);
        $this->ownsChannel($request, $channel);

        if (! $channel->is($request->user()->primaryChannel)) {
            return back()->withErrors(['name' => 'Kanal ini dibatasi. Hanya kanal utama yang bisa diubah.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        $channel->update([
            'name' => trim(strip_tags($validated['name'])),
            'slug' => Channel::uniqueSlug($validated['name'], $channel->id),
            'bio' => trim(strip_tags((string) ($validated['bio'] ?? ''))),
            'color' => $validated['color'],
            'status' => $channel->status === 'suspended' ? 'suspended' : $validated['status'],
        ]);
        $this->audit->log($request->user(), 'Ubah kanal', Channel::class, $channel->id, null, $channel->name, $channel->status, $request);

        return back()->with('status', 'Kanal diperbarui.');
    }

    public function stories(Request $request): View
    {
        $this->requireWriter($request);

        $search = trim((string) $request->string('q'));
        $like = QuerySearch::like($search);

        $stories = Story::query()
            ->whereHas('channel', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with('channel', 'category')
            ->withCount('episodes')
            ->when($like, fn ($query) => $query->where('title', 'like', $like))
            ->latest()
            ->paginate(QuerySearch::perPage())
            ->withQueryString();

        return view('studio.stories', [
            'stories' => $stories,
            'search' => $search,
            'primaryChannel' => $request->user()->primaryChannel,
            'categories' => Category::query()->orderBy('name')->get(),
            'prices' => SiteConfig::storyPrices(),
        ]);
    }

    public function storeStory(Request $request): RedirectResponse
    {
        $this->requireWriter($request);
        $channel = $request->user()->primaryChannel;

        if (! $channel) {
            return redirect()->route('studio.channels')->withErrors(['name' => 'Buat kanal terlebih dahulu.']);
        }

        $validated = $this->validateStory($request);

        $story = Story::query()->create([
            'channel_id' => $channel->id,
            'category_id' => $validated['category_id'],
            'title' => trim(strip_tags($validated['title'])),
            'slug' => Story::uniqueSlug($validated['title']),
            'synopsis' => trim(strip_tags($validated['synopsis'])),
            'price' => (int) $validated['price'],
            'free_episode_count' => (int) $validated['free_episode_count'],
            'status' => 'draft',
            ...$this->coverPayload($request, $validated),
        ]);

        $this->audit->log($request->user(), 'Buat serial', Story::class, $story->id, null, $story->title, null, $request);

        return redirect()->route('studio.episodes', ['story' => $story->id])->with('status', 'Serial disimpan sebagai draf.');
    }

    public function updateStory(Request $request, Story $story): RedirectResponse
    {
        $this->requireWriter($request);
        $this->ownsStory($request, $story);
        $validated = $this->validateStory($request, $story->id);

        $story->update([
            'category_id' => $validated['category_id'],
            'title' => trim(strip_tags($validated['title'])),
            'slug' => Story::uniqueSlug($validated['title'], $story->id),
            'synopsis' => trim(strip_tags($validated['synopsis'])),
            'price' => (int) $validated['price'],
            'free_episode_count' => (int) $validated['free_episode_count'],
            'status' => $validated['status'],
            ...$this->coverPayload($request, $validated, $story),
        ]);

        if ($story->status === 'published') {
            $story->publishToCatalog();
        }

        $this->audit->log($request->user(), 'Ubah serial', Story::class, $story->id, null, $story->title, $story->status, $request);

        return back()->with('status', 'Serial diperbarui.');
    }

    public function episodes(Request $request): View
    {
        $this->requireWriter($request);
        $filter = (string) $request->string('status', 'semua');
        $search = trim((string) $request->string('q'));
        $like = QuerySearch::like($search);
        $episodes = Episode::query()
            ->whereHas('story.channel', fn ($query) => $query->where('user_id', $request->user()->id))
            ->with(['story:id,title,channel_id', 'editor:id,name'])
            ->when($filter !== 'semua', fn ($query) => $query->where('status', $filter))
            ->when($like, function ($query) use ($like): void {
                $query->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhereHas('story', fn ($inner) => $inner->where('title', 'like', $like));
                });
            })
            ->latest('updated_at')
            ->paginate(QuerySearch::perPage())
            ->withQueryString();

        return view('studio.episodes', [
            'episodes' => $episodes,
            'filter' => $filter,
            'search' => $search,
            'stories' => Story::query()
                ->whereHas('channel', fn ($query) => $query->where('user_id', $request->user()->id))
                ->orderBy('title')
                ->limit(100)
                ->get(['id', 'title']),
            'editors' => User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', GobioRoles::EDITOR))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function storeEpisode(Request $request): RedirectResponse
    {
        $this->requireWriter($request);
        $validated = $this->validateEpisode($request);
        $story = $this->ownedStory($request, (int) $validated['story_id']);
        $body = $this->episodeBody($validated['body']);

        $episode = Episode::query()->create([
            'story_id' => $story->id,
            'number' => (int) $validated['number'],
            'title' => trim(strip_tags($validated['title'])),
            'body' => $body,
            'access' => $validated['access'],
            'status' => EpisodeStatus::Draft,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'word_count' => Episode::countWords($body),
        ]);
        $this->audit->log($request->user(), 'Buat episode', Episode::class, $episode->id, null, $episode->title, null, $request);

        return redirect()->route('studio.episodes')->with('status', 'Episode disimpan sebagai draf.');
    }

    public function updateEpisode(Request $request, Episode $episode): RedirectResponse
    {
        $this->requireWriter($request);
        $this->ownsEpisode($request, $episode);

        if (! in_array($episode->status, [EpisodeStatus::Draft, EpisodeStatus::Revision], true)) {
            abort(403, 'Episode yang sudah dikirim tidak dapat diubah.');
        }

        $validated = $this->validateEpisode($request, $episode);
        $story = $this->ownedStory($request, (int) $validated['story_id']);
        $body = $this->episodeBody($validated['body']);

        $episode->update([
            'story_id' => $story->id,
            'number' => (int) $validated['number'],
            'title' => trim(strip_tags($validated['title'])),
            'body' => $body,
            'access' => $validated['access'],
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'word_count' => Episode::countWords($body),
        ]);
        $this->audit->log($request->user(), 'Ubah episode', Episode::class, $episode->id, null, $episode->title, $episode->status->value, $request);

        return back()->with('status', 'Draf episode disimpan.');
    }

    public function submitEpisode(Request $request, Episode $episode): RedirectResponse
    {
        $this->requireWriter($request);
        $this->ownsEpisode($request, $episode);

        if (! in_array($episode->status, [EpisodeStatus::Draft, EpisodeStatus::Revision], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'editor_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $editorId = isset($validated['editor_id']) ? (int) $validated['editor_id'] : null;

        if ($editorId !== null) {
            $isEditor = User::query()
                ->whereKey($editorId)
                ->whereHas('roles', fn ($query) => $query->where('name', GobioRoles::EDITOR))
                ->exists();

            if (! $isEditor) {
                throw ValidationException::withMessages([
                    'editor_id' => 'Pilih editor yang terdaftar.',
                ]);
            }
        }

        $this->responsibility->requireAndRecord(
            $request,
            $request->user(),
            ResponsibilityAcceptanceRecorder::CONTEXT_EPISODE,
            $episode,
        );

        $episode->status = EpisodeStatus::Submitted;
        $episode->editor_id = $editorId;
        $episode->save();
        $this->audit->log($request->user(), 'Kirim episode ke editor', Episode::class, $episode->id, 'draft', 'submitted', $episode->title, $request);

        return back()->with('status', 'Naskah dikirim ke editor.');
    }

    public function uploadEpisodeImage(Request $request): JsonResponse
    {
        $this->requireWriter($request);

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
        ]);

        $directory = public_path('episode-images');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            abort(500, 'Tidak bisa menyimpan gambar.');
        }

        $name = $request->file('image')->hashName();
        $request->file('image')->move($directory, $name);

        return response()->json([
            'url' => '/episode-images/'.$name,
        ]);
    }

    public function earnings(Request $request): View
    {
        $this->requireWriter($request);
        $user = $request->user();

        return view('studio.earnings', [
            'available' => $this->earnings->availableAmount($user),
            'pending' => $this->earnings->pendingAmount($user),
            'paid' => $this->earnings->paidAmount($user),
            'shares' => RevenueShare::query()->where('user_id', $user->id)->latest()->paginate(QuerySearch::perPage())->withQueryString(),
            'payouts' => Payout::query()->where('user_id', $user->id)->latest()->limit(20)->get(),
            'profile' => $user->authorProfile,
            'minPayout' => SiteConfig::minPayout(),
        ]);
    }

    public function requestPayout(Request $request): RedirectResponse
    {
        $this->requireWriter($request);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
        ]);

        $this->earnings->request($request->user(), (int) $validated['amount']);
        $this->audit->log($request->user(), 'Ajukan pencairan', Payout::class, null, null, (string) $validated['amount'], null, $request);

        return back()->with('status', 'Pengajuan pencairan terkirim.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStory(Request $request, ?int $storyId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'synopsis' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'integer', Rule::in(array_merge([0], SiteConfig::storyPrices()))],
            'free_episode_count' => ['required', 'integer', 'min:0', 'max:100'],
            'cover_type' => ['required', Rule::in(['gradient', 'upload', 'link'])],
            'cover_from' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'cover_to' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'cover_url' => ['required_if:cover_type,link', 'nullable', 'url', 'max:2048', 'starts_with:https://,http://'],
            'cover_file' => [
                Rule::requiredIf(fn (): bool => $request->input('cover_type') === 'upload'
                    && ($storyId === null || ! Story::query()->whereKey($storyId)->whereNotNull('cover_path')->exists())),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'status' => [$storyId ? 'required' : 'nullable', Rule::in(['draft', 'published'])],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function coverPayload(Request $request, array $validated, ?Story $story = null): array
    {
        $type = (string) $validated['cover_type'];
        $previousPath = $story?->cover_path;

        $path = $type === 'upload'
            ? $this->storeCoverFile($request, $previousPath)
            : null;

        if ($type !== 'upload' && filled($previousPath) && is_file(public_path($previousPath))) {
            @unlink(public_path($previousPath));
        }

        return [
            'cover_type' => $type,
            'cover_from' => $validated['cover_from'] ?? $story?->cover_from ?? '#8A5A2B',
            'cover_to' => $validated['cover_to'] ?? $story?->cover_to ?? '#2B1A0E',
            'cover_url' => $type === 'link' ? ($validated['cover_url'] ?? null) : null,
            'cover_path' => $path,
        ];
    }

    private function storeAuthorPhoto(Request $request, ?string $previous = null): string
    {
        $directory = public_path('penulis-foto');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            abort(500, 'Tidak bisa menyimpan foto.');
        }

        $name = $request->file('photo')->hashName();
        $request->file('photo')->move($directory, $name);

        if (filled($previous) && $previous !== 'penulis-foto/'.$name && is_file(public_path($previous))) {
            @unlink(public_path($previous));
        }

        return 'penulis-foto/'.$name;
    }

    private function storeCoverFile(Request $request, ?string $previous = null): ?string
    {
        if (! $request->hasFile('cover_file')) {
            return $previous;
        }

        $directory = public_path('covers');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            abort(500, 'Tidak bisa menyimpan cover.');
        }

        $name = $request->file('cover_file')->hashName();
        $request->file('cover_file')->move($directory, $name);

        if (filled($previous) && $previous !== 'covers/'.$name && is_file(public_path($previous))) {
            @unlink(public_path($previous));
        }

        return 'covers/'.$name;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateEpisode(Request $request, ?Episode $episode = null): array
    {
        $storyId = (int) $request->input('story_id');

        return $request->validate([
            'story_id' => ['required', 'integer'],
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:500',
                Rule::unique('episodes', 'number')->where('story_id', $storyId)->ignore($episode?->id),
            ],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:200000'],
            'access' => ['required', Rule::in(['free', 'premium'])],
            'scheduled_at' => ['nullable', 'date'],
        ]);
    }

    private function episodeBody(string $html): string
    {
        $body = EpisodeHtml::sanitize($html);

        if (EpisodeHtml::plainText($body) === '') {
            throw ValidationException::withMessages([
                'body' => 'Naskah tidak boleh kosong.',
            ]);
        }

        return $body;
    }

    private function requireWriter(Request $request): void
    {
        $this->accounts->provision($request->user());

        if (! $request->user()->isWriter()) {
            throw new HttpResponseException(redirect()->route('studio.dashboard'));
        }
    }

    private function ownsChannel(Request $request, Channel $channel): void
    {
        if ($channel->user_id !== $request->user()->id) {
            abort(404);
        }
    }

    private function ownsStory(Request $request, Story $story): void
    {
        $story->loadMissing('channel');
        $this->ownsChannel($request, $story->channel);
    }

    private function ownedStory(Request $request, int $storyId): Story
    {
        $story = Story::query()->whereKey($storyId)->firstOrFail();
        $this->ownsStory($request, $story);

        return $story;
    }

    private function ownsEpisode(Request $request, Episode $episode): void
    {
        $episode->loadMissing('story.channel');
        $this->ownsChannel($request, $episode->story->channel);
    }
}
