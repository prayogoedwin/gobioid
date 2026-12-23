<?php

namespace App\Http\Controllers\Gobio;

use App\Http\Controllers\Controller;
use App\Models\Story;
use App\Models\User;
use App\Support\IndonesiaProvinces;
use App\Support\QuerySearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WriterDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $province = (string) $request->string('provinsi');
        $like = QuerySearch::like($search);

        $writers = User::query()
            ->whereHas('authorProfile', fn ($query) => $query->whereNotNull('activated_at'))
            ->whereHas('channels', fn ($query) => $query->where('status', 'published'))
            ->with('authorProfile')
            ->when($province !== '' && in_array($province, IndonesiaProvinces::all(), true), function ($query) use ($province): void {
                $query->whereHas('authorProfile', fn ($inner) => $inner->where('province', $province));
            })
            ->when($like, function ($query) use ($like): void {
                $query->where(function ($query) use ($like): void {
                    $query->where('name', 'like', $like)
                        ->orWhereHas('authorProfile', fn ($inner) => $inner->where('pen_name', 'like', $like));
                });
            })
            ->orderBy('name')
            ->paginate(24)
            ->withQueryString();

        return view('gobio.writers', [
            'writers' => $writers,
            'search' => $search,
            'province' => $province,
            'provinces' => IndonesiaProvinces::all(),
        ]);
    }

    public function show(User $user): View
    {
        $user->load(['authorProfile', 'channels' => fn ($query) => $query->published()->withCount([
            'stories as published_stories_count' => fn ($inner) => $inner->where('status', 'published'),
        ])]);

        if (! $user->isWriter() || $user->channels->isEmpty()) {
            abort(404);
        }

        $stories = Story::query()
            ->published()
            ->whereHas('channel', fn ($query) => $query->where('user_id', $user->id)->where('status', 'published'))
            ->with(['channel.user.authorProfile', 'category'])
            ->withCount('episodes')
            ->latest()
            ->get();

        return view('gobio.writer', [
            'writer' => $user,
            'stories' => $stories,
        ]);
    }
}
