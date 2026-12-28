<?php

namespace App\Http\Controllers\Gobio;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Channel;
use App\Models\Episode;
use App\Models\ReadingProgress;
use App\Models\Story;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function home(): View
    {
        $with = ['channel.user.authorProfile', 'category'];
        $stories = Story::query()->published()->with($with)->withCount('episodes');

        $featured = (clone $stories)->where('is_featured', true)->latest()->first()
            ?? (clone $stories)->latest()->first();

        return view('gobio.home', [
            'featured' => $featured,
            'latest' => (clone $stories)->latest()->take(5)->get(),
            'popular' => (clone $stories)->orderByDesc('reads_count')->take(5)->get(),
            'channels' => Channel::query()->publicPrimary()->with([
                'user' => fn ($query) => $query->with('authorProfile')->withCount(User::publicAuthorCounts()),
            ])->latest('updated_at')->take(4)->get(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function explore(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $category = (string) $request->string('kategori');
        $access = (string) $request->string('akses');

        $stories = Story::query()
            ->published()
            ->with(['channel.user.authorProfile', 'category'])
            ->withCount('episodes')
            ->when($category !== '', fn ($query) => $query->whereHas('category', fn ($inner) => $inner->where('slug', $category)))
            ->when($access === 'gratis', fn ($query) => $query->where('price', 0))
            ->when($access === 'premium', fn ($query) => $query->where('price', '>', 0))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function ($query) use ($like): void {
                    $query->where('title', 'like', $like)
                        ->orWhere('synopsis', 'like', $like)
                        ->orWhereHas('channel.user.authorProfile', fn ($inner) => $inner->where('pen_name', 'like', $like))
                        ->orWhereHas('category', fn ($inner) => $inner->where('name', 'like', $like));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('gobio.explore', [
            'stories' => $stories,
            'categories' => Category::query()->orderBy('name')->get(),
            'search' => $search,
            'category' => $category,
            'access' => $access,
        ]);
    }

    public function channel(Channel $channel): View|RedirectResponse
    {
        if ($channel->status !== 'published') {
            abort(404);
        }

        $primary = $channel->resolvePublicPrimary();

        if (! $primary->is($channel)) {
            return redirect()->route('channels.show', $primary);
        }

        $channel->load([
            'user' => fn ($query) => $query->with('authorProfile')->withCount(User::publicAuthorCounts()),
        ]);

        $stories = Story::query()
            ->published()
            ->whereHas('channel', fn ($query) => $query->where('user_id', $channel->user_id))
            ->with(['channel.user.authorProfile', 'category'])
            ->withCount('episodes')
            ->latest()
            ->get();

        return view('gobio.channel', [
            'channel' => $channel,
            'stories' => $stories,
            'subscription' => $this->access->activeSubscription(auth()->user(), $channel->user_id),
        ]);
    }

    public function story(Request $request, Story $story): View
    {
        $this->ensurePublic($story);
        $story->load(['channel.user.authorProfile', 'category', 'episodes' => fn ($query) => $query->visible()]);
        $story->loadCount('likes');

        if (! $request->session()->get('read_story_'.$story->id)) {
            $story->increment('reads_count');
            $request->session()->put('read_story_'.$story->id, true);
        }

        $progress = null;
        $bookmarked = false;
        $owned = false;

        if ($user = $request->user()) {
            $progress = ReadingProgress::query()->where('user_id', $user->id)->where('story_id', $story->id)->value('episode_number');
            $bookmarked = $user->id && $story->bookmarks()->where('user_id', $user->id)->exists();
            $owned = $this->access->ownsStory($user, $story);
        }

        return view('gobio.story', [
            'story' => $story,
            'progress' => $progress,
            'bookmarked' => $bookmarked,
            'liked' => $story->isLikedBy($request->user()),
            'owned' => $owned,
            'subscribed' => $this->access->subscribedToAuthor($request->user(), $story->channel->user_id),
        ]);
    }

    public function read(Request $request, Story $story, int $number): View
    {
        $this->ensurePublic($story);

        $episode = Episode::query()
            ->where('story_id', $story->id)
            ->visible()
            ->where('number', $number)
            ->firstOrFail();

        $story->load(['channel.user.authorProfile', 'episodes' => fn ($query) => $query->visible()]);
        $story->loadCount('likes');
        $episode->load('editor:id,name');
        $unlocked = $this->access->canRead($request->user(), $story, $episode);

        if ($unlocked && $request->user()) {
            ReadingProgress::query()->updateOrCreate(
                ['user_id' => $request->user()->id, 'story_id' => $story->id],
                ['episode_number' => $episode->number],
            );
        }

        $total = $story->episodes->count();

        return view('gobio.read', [
            'story' => $story,
            'episode' => $episode,
            'unlocked' => $unlocked,
            'liked' => $story->isLikedBy($request->user()),
            'body' => $unlocked ? $episode->body : null,
            'total' => $total,
            'subscribed' => $this->access->subscribedToAuthor($request->user(), $story->channel->user_id),
            'owned' => $this->access->ownsStory($request->user(), $story),
        ]);
    }

    private function ensurePublic(Story $story): void
    {
        $story->loadMissing('channel');

        if ($story->status !== 'published' || $story->channel?->status !== 'published') {
            abort(404);
        }
    }
}
