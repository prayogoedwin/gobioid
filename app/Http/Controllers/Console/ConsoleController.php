<?php

namespace App\Http\Controllers\Console;

use App\Enums\EpisodeStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\RevenueShare;
use App\Models\Story;
use App\Models\User;
use App\Services\AppNotifier;
use App\Services\AuditLogger;
use App\Services\EarningsService;
use App\Support\EpisodeHtml;
use App\Support\GobioRoles;
use App\Support\GobioTable;
use App\Support\Money;
use App\Support\QuerySearch;
use App\Support\SiteConfig;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ConsoleController extends Controller
{
    public function __construct(
        private AuditLogger $audit,
        private EarningsService $earnings,
        private AppNotifier $notifier,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        return view('console.dashboard', [
            'submitted' => Episode::query()->where('status', EpisodeStatus::Submitted)->count(),
            'revision' => Episode::query()->where('status', EpisodeStatus::Revision)->count(),
            'pendingPayments' => Payment::query()->where('status', 'pending')->count(),
            'requestedPayouts' => Payout::query()->where('status', 'requested')->count(),
            'users' => User::query()->visibleTo($user)->count(),
            'readers' => User::query()
                ->visibleTo($user)
                ->whereHas('roles', fn ($query) => $query->where('name', GobioRoles::UMUM))
                ->whereDoesntHave('authorProfile', fn ($query) => $query->whereNotNull('activated_at'))
                ->count(),
            'writers' => User::query()->visibleTo($user)->whereHas('authorProfile', fn ($query) => $query->whereNotNull('activated_at'))->count(),
            'stories' => Story::query()->where('status', 'published')->count(),
            'queue' => Episode::query()
                ->where('status', EpisodeStatus::Submitted)
                ->with('story.channel.user')
                ->select('id', 'story_id', 'number', 'title', 'status', 'updated_at')
                ->latest()
                ->limit(8)
                ->get(),
            'canEditorial' => $user->hasPermission('manage-editorial'),
            'canFinance' => $user->hasPermission('manage-finance'),
            'canUsers' => $user->hasPermission('manage-users'),
        ]);
    }

    public function editorial(Request $request): View
    {
        $this->allows($request, 'manage-editorial');
        $status = (string) $request->string('status', EpisodeStatus::Submitted->value);
        $search = trim((string) $request->string('q'));
        $like = QuerySearch::like($search);
        $episode = null;

        if ($request->filled('episode')) {
            $episode = Episode::query()
                ->with(['story.channel.user.authorProfile', 'responsibilityAcceptances', 'editor:id,name'])
                ->find($request->integer('episode'));

            if ($episode && ! $this->canHandleEpisode($request->user(), $episode)) {
                abort(403);
            }
        }

        $episodes = $this->editorialQueue($request->user())
            ->where('status', $status)
            ->with(['story:id,title,channel_id', 'story.channel:id,name,user_id', 'story.channel.user:id,name', 'editor:id,name'])
            ->select('id', 'story_id', 'editor_id', 'number', 'title', 'status', 'updated_at')
            ->when($like, function ($query) use ($like): void {
                $query->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhereHas('story', fn ($inner) => $inner->where('title', 'like', $like))
                        ->orWhereHas('story.channel.user', fn ($inner) => $inner->where('name', 'like', $like));
                });
            })
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return view('console.editorial', [
            'status' => $status,
            'search' => $search,
            'episodes' => $episodes,
            'episode' => $episode,
            'counts' => $this->editorialQueue($request->user())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'canEditManuscript' => $episode && $episode->status === EpisodeStatus::Submitted,
        ]);
    }

    public function claimEpisode(Request $request, Episode $episode): RedirectResponse
    {
        $this->allows($request, 'manage-editorial');

        if ($episode->status !== EpisodeStatus::Submitted) {
            abort(403);
        }

        if ($episode->editor_id !== null && $episode->editor_id !== $request->user()->id && ! $this->canOverseeEditorial($request->user())) {
            abort(403);
        }

        if ($episode->editor_id === null) {
            $episode->editor_id = $request->user()->id;
            $episode->save();
            $this->audit->log($request->user(), 'Ambil naskah', Episode::class, $episode->id, null, $episode->title, null, $request);
        }

        return redirect()->route('console.editorial', ['status' => $episode->status->value, 'episode' => $episode->id])
            ->with('status', 'Naskah diambil.');
    }

    public function updateManuscript(Request $request, Episode $episode): RedirectResponse
    {
        $this->allows($request, 'manage-editorial');
        $this->assertCanHandleEpisode($request->user(), $episode);

        if (! in_array($episode->status, [EpisodeStatus::Submitted, EpisodeStatus::Revision], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:200000'],
        ]);

        $body = EpisodeHtml::sanitize($validated['body']);

        if (EpisodeHtml::plainText($body) === '') {
            throw ValidationException::withMessages(['body' => 'Naskah tidak boleh kosong.']);
        }

        $before = $episode->title;
        $episode->title = trim(strip_tags($validated['title']));
        $episode->body = $body;
        $episode->word_count = Episode::countWords($body);

        if ($episode->editor_id === null) {
            $episode->editor_id = $request->user()->id;
        }

        $episode->save();
        $this->audit->log($request->user(), 'Edit naskah', Episode::class, $episode->id, $before, $episode->title, null, $request);

        return redirect()->route('console.editorial', ['status' => $episode->status->value, 'episode' => $episode->id])
            ->with('status', 'Naskah disimpan.');
    }

    public function uploadEpisodeImage(Request $request): JsonResponse
    {
        $this->allows($request, 'manage-editorial');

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

    public function decide(Request $request, Episode $episode): RedirectResponse
    {
        $this->allows($request, 'manage-editorial');
        $this->assertCanHandleEpisode($request->user(), $episode);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'revision', 'reject', 'takedown'])],
            'note' => ['nullable', 'string', 'max:2000'],
            'publish' => ['nullable', Rule::in(['now', 'schedule'])],
        ]);

        $note = trim(strip_tags((string) ($validated['note'] ?? '')));
        $before = $episode->status->value;
        $fromLive = in_array($episode->status, [EpisodeStatus::Published, EpisodeStatus::Scheduled], true);

        if (in_array($validated['decision'], ['revision', 'reject', 'takedown'], true) && $note === '') {
            return back()->withErrors(['note' => 'Catatan wajib diisi.']);
        }

        if ($validated['decision'] === 'takedown' && ! $fromLive) {
            abort(403);
        }

        if ($validated['decision'] === 'approve' && $episode->status !== EpisodeStatus::Submitted) {
            abort(403);
        }

        if ($validated['decision'] === 'reject' && $episode->status !== EpisodeStatus::Submitted) {
            abort(403);
        }

        if ($validated['decision'] === 'revision' && $episode->status !== EpisodeStatus::Submitted && ! $fromLive) {
            abort(403);
        }

        if ($episode->editor_id === null) {
            $episode->editor_id = $request->user()->id;
        }

        if ($validated['decision'] === 'revision') {
            $episode->status = EpisodeStatus::Revision;
            $episode->editor_note = $note;
            if ($fromLive) {
                $episode->published_at = null;
            }
        }

        if ($validated['decision'] === 'reject' || $validated['decision'] === 'takedown') {
            $episode->status = EpisodeStatus::Rejected;
            $episode->editor_note = $note;
        }

        if ($validated['decision'] === 'approve') {
            $schedule = ($validated['publish'] ?? 'now') === 'schedule'
                && $episode->scheduled_at
                && $episode->scheduled_at->isFuture();

            $episode->status = $schedule ? EpisodeStatus::Scheduled : EpisodeStatus::Published;
            $episode->published_at = $schedule ? null : now();

            if ($note !== '') {
                $episode->editor_note = $note;
            }
        }

        $episode->save();

        if ($episode->status === EpisodeStatus::Published) {
            $episode->loadMissing('story.channel');
            $episode->story?->publishToCatalog();
        }

        $this->audit->log(
            $request->user(),
            'Editorial '.$validated['decision'],
            Episode::class,
            $episode->id,
            $before,
            $episode->status->value,
            $note,
            $request,
        );

        $this->notifyEditorial($episode, $validated['decision'], $note, $before);

        return redirect()->route('console.editorial', ['status' => $episode->status->value, 'episode' => $episode->id])
            ->with('status', 'Status naskah diperbarui.');
    }

    public function content(Request $request): View
    {
        $this->allows($request, 'manage-content');

        return view('console.content', [
            'categories' => Category::query()->withCount('stories')->orderBy('name')->get(),
            'canManageCategories' => GobioRoles::canManageCategories($request->user()),
        ]);
    }

    public function channelsData(Request $request): JsonResponse
    {
        $this->allows($request, 'manage-content');

        $query = Channel::query()
            ->select('channels.*')
            ->with('user.authorProfile')
            ->withCount('stories');

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where(function ($query) use ($like): void {
                    $query->where('channels.name', 'like', $like)
                        ->orWhereHas('user', fn ($inner) => $inner->where('name', 'like', $like))
                        ->orWhereHas('user.authorProfile', fn ($inner) => $inner->where('pen_name', 'like', $like));
                });
            }, true)
            ->addColumn('name_label', fn (Channel $channel): string => '<a href="'.e(route('channels.show', $channel)).'" class="font-semibold hover:text-gold-600">'.e($channel->name).'</a>')
            ->addColumn('author', fn (Channel $channel): string => e($channel->authorName()))
            ->addColumn('actions', function (Channel $channel): string {
                return GobioTable::actions([
                    [
                        'type' => 'link',
                        'label' => 'Lihat',
                        'url' => route('channels.show', $channel),
                    ],
                    [
                        'type' => 'form',
                        'label' => $channel->status === 'suspended' ? 'Aktifkan' : 'Tangguhkan',
                        'url' => route('console.channels.status', $channel),
                        'class' => $channel->status === 'suspended' ? 'dt-btn' : 'dt-btn dt-btn-warn',
                    ],
                ]);
            })
            ->rawColumns(['name_label', 'actions'])
            ->toJson();
    }

    public function storiesData(Request $request): JsonResponse
    {
        $this->allows($request, 'manage-content');

        $query = Story::query()
            ->select('stories.*')
            ->with(['channel', 'category']);

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where(function ($query) use ($like): void {
                    $query->where('stories.title', 'like', $like)
                        ->orWhereHas('channel', fn ($inner) => $inner->where('name', 'like', $like));
                });
            }, true)
            ->addColumn('title_label', fn (Story $story): string => '<a href="'.e(route('stories.show', $story)).'" class="font-semibold hover:text-gold-600">'.e($story->title).'</a>')
            ->addColumn('channel_name', fn (Story $story): string => e($story->channel?->name ?? '—'))
            ->addColumn('price_label', fn (Story $story): string => $story->price ? e(Money::rp($story->price)) : 'Gratis')
            ->addColumn('actions', function (Story $story): string {
                return GobioTable::actions([
                    [
                        'type' => 'link',
                        'label' => 'Lihat',
                        'url' => route('stories.show', $story),
                    ],
                    [
                        'type' => 'form',
                        'label' => $story->is_featured ? 'Hapus pilihan' : 'Jadikan pilihan',
                        'url' => route('console.stories.feature', $story),
                        'class' => 'dt-btn',
                    ],
                ]);
            })
            ->rawColumns(['title_label', 'actions'])
            ->toJson();
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $this->allows($request, 'manage-content');
        $validated = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $name = trim(strip_tags($validated['name']));

        $category = Category::query()->create([
            'name' => $name,
            'slug' => Category::uniqueSlug($name),
        ]);

        $this->audit->log($request->user(), 'Tambah kategori', Category::class, $category->id, null, $name, null, $request);

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $this->allowsCategoryManagement($request);
        $name = $this->validatedCategoryName($request);

        if ($name === $category->name) {
            return back()->with('status', 'Kategori diperbarui.');
        }

        $before = $category->name;
        $category->update([
            'name' => $name,
            'slug' => Category::uniqueSlug($name, $category->id),
        ]);

        $this->audit->log($request->user(), 'Ubah kategori', Category::class, $category->id, $before, $name, null, $request);

        return back()->with('status', 'Kategori diperbarui.');
    }

    public function destroyCategory(Request $request, Category $category): RedirectResponse
    {
        $this->allowsCategoryManagement($request);

        if ($category->stories()->exists()) {
            return back()->withErrors([
                'category' => 'Kategori masih dipakai serial. Pindahkan serial ke kategori lain sebelum menghapus.',
            ]);
        }

        $name = $category->name;
        $id = $category->id;
        $category->delete();

        $this->audit->log($request->user(), 'Hapus kategori', Category::class, $id, $name, null, null, $request);

        return back()->with('status', 'Kategori dihapus.');
    }

    public function feature(Request $request, Story $story): RedirectResponse
    {
        $this->allows($request, 'manage-content');
        $story->is_featured = ! $story->is_featured;
        $story->save();

        $this->audit->log(
            $request->user(),
            $story->is_featured ? 'Jadikan pilihan' : 'Hapus pilihan',
            Story::class,
            $story->id,
            null,
            $story->title,
            null,
            $request,
        );

        return back()->with('status', $story->is_featured ? 'Serial dijadikan pilihan.' : 'Serial tidak lagi jadi pilihan.');
    }

    public function channelStatus(Request $request, Channel $channel): RedirectResponse
    {
        $this->allows($request, 'manage-content');
        $channel->status = $channel->status === 'suspended' ? 'published' : 'suspended';
        $channel->save();

        $this->audit->log($request->user(), 'Status kanal', Channel::class, $channel->id, null, $channel->status, null, $request);

        if ($author = $channel->user) {
            $active = $channel->status === 'published';
            $this->notifier->send(
                $author,
                $active ? 'Kanal diaktifkan' : 'Kanal ditangguhkan',
                $active
                    ? 'Kanal "'.$channel->name.'" aktif kembali.'
                    : 'Kanal "'.$channel->name.'" ditangguhkan oleh editor.',
                route('studio.channels'),
            );
        }

        return back()->with('status', 'Status kanal diperbarui.');
    }

    public function payments(Request $request): View
    {
        $this->allows($request, 'manage-finance');
        $status = (string) $request->string('status');

        if (! in_array($status, ['pending', 'paid', 'failed'], true)) {
            $status = '';
        }

        return view('console.payments', [
            'status' => $status,
            'gross' => (int) RevenueShare::query()->sum('gross'),
            'authorShare' => (int) RevenueShare::query()->sum('author_amount'),
            'platformShare' => (int) RevenueShare::query()->sum('platform_amount'),
        ]);
    }

    public function paymentsData(Request $request): JsonResponse
    {
        $this->allows($request, 'manage-finance');
        $status = (string) $request->string('status');

        if (! in_array($status, ['pending', 'paid', 'failed'], true)) {
            $status = '';
        }

        $query = Payment::query()
            ->select('payments.*')
            ->with('user')
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->where(function ($query) use ($like): void {
                    $query->where('payments.mayar_invoice_id', 'like', $like)
                        ->orWhereHas('user', fn ($inner) => $inner->where('name', 'like', $like)->orWhere('email', 'like', $like));
                });
            }, true)
            ->addColumn('user_name', fn (Payment $payment): string => e($payment->user?->name ?? '—').'<div class="text-[11px] text-ink-400">'.e($payment->user?->email ?? '').'</div>')
            ->addColumn('amount_label', fn (Payment $payment): string => e(Money::rp($payment->amount)))
            ->addColumn('invoice', fn (Payment $payment): string => e($payment->mayar_invoice_id ?: '—'))
            ->rawColumns(['user_name'])
            ->toJson();
    }

    public function payouts(Request $request): View
    {
        $this->allows($request, 'manage-finance');
        $status = (string) $request->string('status');

        if (! in_array($status, ['requested', 'paid'], true)) {
            $status = '';
        }

        return view('console.payouts', ['status' => $status]);
    }

    public function payoutsData(Request $request): JsonResponse
    {
        $this->allows($request, 'manage-finance');
        $status = (string) $request->string('status');

        if (! in_array($status, ['requested', 'paid'], true)) {
            $status = '';
        }

        $query = Payout::query()
            ->select('payouts.*')
            ->with('user.authorProfile')
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($request): void {
                $like = QuerySearch::like((string) $request->input('search.value'));

                if ($like === null) {
                    return;
                }

                $query->whereHas('user', function ($inner) use ($like): void {
                    $inner->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('authorProfile', fn ($profile) => $profile->where('pen_name', 'like', $like));
                });
            }, true)
            ->addColumn('author', fn (Payout $payout): string => e($payout->user?->penName() ?? '—'))
            ->addColumn('account', fn (Payout $payout): string => e($payout->user?->authorProfile?->maskedAccount() ?? '—'))
            ->addColumn('amount_label', fn (Payout $payout): string => e(Money::rp($payout->amount)))
            ->addColumn('actions', function (Payout $payout): string {
                if ($payout->status === 'paid') {
                    return '<span class="text-[11px] font-mono text-ink-400">'.e($payout->transfer_reference ?: '—').'</span>';
                }

                return '<form method="POST" action="'.e(route('console.payouts.pay', $payout)).'" class="dt-actions">'
                    .csrf_field()->toHtml()
                    .'<input name="transfer_reference" placeholder="No. referensi" required class="dt-input">'
                    .'<button class="dt-btn">Bayar</button></form>';
            })
            ->rawColumns(['actions'])
            ->toJson();
    }

    public function payPayout(Request $request, Payout $payout): RedirectResponse
    {
        $this->allows($request, 'manage-finance');

        $validated = $request->validate([
            'transfer_reference' => ['required', 'string', 'max:80'],
        ]);

        $this->earnings->markPaid($request->user(), $payout, trim($validated['transfer_reference']));

        $payout->loadMissing('user');

        if ($payout->user) {
            $this->notifier->send(
                $payout->user,
                'Pencairan dibayar',
                'Pengajuan pencairan Anda telah ditandai dibayar. Referensi: '.$validated['transfer_reference'].'.',
                route('studio.earnings'),
            );
        }

        return back()->with('status', 'Pencairan ditandai sudah dibayar.');
    }

    public function settings(): View
    {
        $this->allows(request(), 'manage-settings');

        return view('console.settings', [
            'config' => [
                'subscription_price' => SiteConfig::subscriptionPrice(),
                'subscription_days' => SiteConfig::subscriptionDays(),
                'story_prices' => implode(', ', SiteConfig::storyPrices()),
                'author_split_percent' => SiteConfig::authorSplitPercent(),
                'min_topup' => SiteConfig::minTopup(),
                'max_topup' => SiteConfig::maxTopup(),
                'topup_options' => implode(', ', SiteConfig::topupOptions()),
                'min_payout' => SiteConfig::minPayout(),
                'hold_days' => SiteConfig::holdDays(),
            ],
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->allows($request, 'manage-settings');

        $validated = $request->validate([
            'subscription_price' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'subscription_days' => ['required', 'integer', 'min:1', 'max:365'],
            'story_prices' => ['required', 'string', 'max:200'],
            'author_split_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'min_topup' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'max_topup' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'topup_options' => ['required', 'string', 'max:200'],
            'min_payout' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'hold_days' => ['required', 'integer', 'min:0', 'max:90'],
        ]);

        if ($validated['max_topup'] < $validated['min_topup']) {
            return back()->withErrors(['max_topup' => 'Maksimum isi saldo harus lebih besar dari minimum.'])->withInput();
        }

        SiteConfig::put('subscription_price', (int) $validated['subscription_price']);
        SiteConfig::put('subscription_days', (int) $validated['subscription_days']);
        SiteConfig::put('story_prices', $this->amounts($validated['story_prices']));
        SiteConfig::put('author_split_percent', (int) $validated['author_split_percent']);
        SiteConfig::put('min_topup', (int) $validated['min_topup']);
        SiteConfig::put('max_topup', (int) $validated['max_topup']);
        SiteConfig::put('topup_options', $this->amounts($validated['topup_options']));
        SiteConfig::put('min_payout', (int) $validated['min_payout']);
        SiteConfig::put('hold_days', (int) $validated['hold_days']);

        $this->audit->log($request->user(), 'Ubah konfigurasi', null, null, null, 'disimpan', null, $request);

        return back()->with('status', 'Konfigurasi disimpan.');
    }

    private function notifyEditorial(Episode $episode, string $decision, string $note, string $before = ''): void
    {
        $episode->loadMissing('story.channel.user');
        $author = $episode->story?->channel?->user;

        if ($author === null) {
            return;
        }

        $title = $episode->title;
        $wasLive = in_array($before, [EpisodeStatus::Published->value, EpisodeStatus::Scheduled->value], true);
        $noteSuffix = $note !== '' ? ' Catatan: '.$note : '';
        $messages = match ($decision) {
            'approve' => ['Episode disetujui', 'Episode "'.$title.'" telah disetujui dan diterbitkan.'],
            'revision' => $wasLive
                ? ['Episode dikembalikan ke revisi', 'Episode "'.$title.'" diturunkan dari terbit agar dapat direvisi.'.$noteSuffix]
                : ['Episode perlu revisi', 'Episode "'.$title.'" dikembalikan untuk revisi.'.$noteSuffix],
            'reject' => ['Episode ditolak', 'Episode "'.$title.'" ditolak.'.$noteSuffix],
            'takedown' => ['Episode diturunkan', 'Episode "'.$title.'" diturunkan dari terbit.'.$noteSuffix],
            default => ['Status episode diperbarui', 'Status episode "'.$title.'" telah diubah.'],
        };

        $this->notifier->send($author, $messages[0], $messages[1], route('studio.episodes'));
    }

    private function allows(Request $request, string $permission): void
    {
        if (! $request->user()?->hasPermission($permission)) {
            abort(403);
        }
    }

    private function canOverseeEditorial(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(
            GobioRoles::SUPER_ADMIN,
            GobioRoles::OWNER,
            GobioRoles::ADMIN,
        );
    }

    /**
     * @return Builder<Episode>
     */
    private function editorialQueue(?User $user)
    {
        $query = Episode::query();

        if ($this->canOverseeEditorial($user)) {
            return $query;
        }

        return $query->where(function ($inner) use ($user): void {
            $inner->whereNull('editor_id')->orWhere('editor_id', $user?->id);
        });
    }

    private function canHandleEpisode(?User $user, Episode $episode): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->canOverseeEditorial($user)) {
            return true;
        }

        return $episode->editor_id === null || $episode->editor_id === $user->id;
    }

    private function assertCanHandleEpisode(?User $user, Episode $episode): void
    {
        if (! $this->canHandleEpisode($user, $episode)) {
            abort(403);
        }
    }

    private function allowsCategoryManagement(Request $request): void
    {
        $this->allows($request, 'manage-content');

        if (! GobioRoles::canManageCategories($request->user())) {
            abort(403);
        }
    }

    private function validatedCategoryName(Request $request): string
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:60']]);
        $name = trim(strip_tags($validated['name']));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama kategori wajib diisi.',
            ]);
        }

        return $name;
    }

    /**
     * @return list<int>
     */
    private function amounts(string $raw): array
    {
        $parts = preg_split('/\s*,\s*/', trim($raw)) ?: [];
        $amounts = [];

        foreach ($parts as $part) {
            if ($part === '' || ! ctype_digit($part)) {
                continue;
            }

            $amount = (int) $part;

            if ($amount > 0 && $amount <= 100000000) {
                $amounts[] = $amount;
            }
        }

        return array_values(array_unique($amounts));
    }
}
