<?php

namespace App\Http\Controllers\Gobio;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\Story;
use App\Models\StoryLike;
use App\Models\Subscription;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = (string) $request->string('tab', 'progress');

        if (! in_array($tab, ['progress', 'owned', 'subs', 'bookmarks', 'history'], true)) {
            $tab = 'progress';
        }

        $items = match ($tab) {
            'owned' => Story::query()
                ->published()
                ->whereIn('id', Purchase::query()->where('user_id', $user->id)->select('story_id'))
                ->with(['channel.user.authorProfile', 'category'])
                ->latest()
                ->paginate(24)
                ->withQueryString(),
            'subs' => Subscription::query()
                ->where('user_id', $user->id)
                ->with('channel.user.authorProfile')
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'bookmarks' => Story::query()
                ->whereIn('id', Bookmark::query()->where('user_id', $user->id)->select('story_id'))
                ->with(['channel.user.authorProfile', 'category'])
                ->latest()
                ->paginate(24)
                ->withQueryString(),
            'history' => app(WalletService::class)->ensure($user)->entries()->latest()->paginate(30)->withQueryString(),
            default => ReadingProgress::query()
                ->where('user_id', $user->id)
                ->with(['story.channel.user.authorProfile', 'story.category'])
                ->latest('updated_at')
                ->paginate(20)
                ->withQueryString(),
        };

        return view('gobio.library', [
            'tab' => $tab,
            'items' => $items,
        ]);
    }

    public function like(Request $request, Story $story): RedirectResponse|JsonResponse
    {
        if ($story->status !== 'published' || $story->channel?->status !== 'published') {
            abort(404);
        }

        $liked = ! $story->likes()->where('user_id', $request->user()->id)->delete();

        if ($liked) {
            StoryLike::query()->createOrFirst([
                'user_id' => $request->user()->id,
                'story_id' => $story->id,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['liked' => $liked, 'count' => $story->likes()->count()]);
        }

        return back()->with('status', $liked ? 'Anda menyukai serial ini.' : 'Suka dibatalkan.');
    }

    public function bookmark(Request $request, Story $story): RedirectResponse
    {
        if ($story->status !== 'published') {
            abort(404);
        }

        $existing = Bookmark::query()->where('user_id', $request->user()->id)->where('story_id', $story->id)->first();

        if ($existing) {
            $existing->delete();
            $message = 'Dihapus dari bookmark.';
        } else {
            Bookmark::query()->create([
                'user_id' => $request->user()->id,
                'story_id' => $story->id,
            ]);
            $message = 'Disimpan ke bookmark.';
        }

        return back()->with('status', $message);
    }
}
