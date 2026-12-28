<?php

namespace App\Http\Controllers\Gobio;

use App\Exceptions\InsufficientFundsException;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Story;
use App\Services\AccessService;
use App\Services\CheckoutService;
use App\Services\WalletService;
use App\Support\SiteConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
        private AccessService $access,
        private WalletService $wallets,
    ) {}

    public function confirmStory(Request $request, Story $story): View
    {
        $this->publicStory($story);
        $wallet = $this->wallets->ensure($request->user());

        return view('gobio.checkout', [
            'type' => 'story',
            'story' => $story,
            'channel' => $story->channel,
            'price' => $story->price,
            'balance' => $wallet->balance,
            'already' => $this->access->ownsStory($request->user(), $story),
        ]);
    }

    public function buyStory(Request $request, Story $story): RedirectResponse
    {
        $this->publicStory($story);

        try {
            $message = $this->checkout->buyStory($request->user(), $story);
        } catch (InsufficientFundsException $exception) {
            return redirect()->route('wallet.index')->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('stories.show', $story)->with('status', $message);
    }

    public function confirmChannel(Request $request, Channel $channel): View|RedirectResponse
    {
        if ($channel->status !== 'published') {
            abort(404);
        }

        $primary = $channel->resolvePublicPrimary();

        if (! $primary->is($channel)) {
            return redirect()->route('checkout.channel', $primary);
        }

        $wallet = $this->wallets->ensure($request->user());

        return view('gobio.checkout', [
            'type' => 'channel',
            'story' => null,
            'channel' => $channel,
            'price' => SiteConfig::subscriptionPrice(),
            'balance' => $wallet->balance,
            'already' => false,
        ]);
    }

    public function subscribe(Request $request, Channel $channel): RedirectResponse
    {
        if ($channel->status !== 'published') {
            abort(404);
        }

        try {
            $message = $this->checkout->subscribe($request->user(), $channel);
        } catch (InsufficientFundsException $exception) {
            return redirect()->route('wallet.index')->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('channels.show', $channel->resolvePublicPrimary())->with('status', $message);
    }

    private function publicStory(Story $story): void
    {
        $story->loadMissing('channel');

        if ($story->status !== 'published' || $story->channel?->status !== 'published' || $story->price < 1) {
            abort(404);
        }
    }
}
