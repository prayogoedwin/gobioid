<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Purchase;
use App\Models\RevenueShare;
use App\Models\Story;
use App\Models\Subscription;
use App\Models\User;
use App\Support\SiteConfig;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private WalletService $wallets,
        private AccessService $access,
    ) {}

    public function buyStory(User $user, Story $story): string
    {
        if ($story->status !== 'published' || $story->channel?->status !== 'published') {
            abort(404);
        }

        if ($story->price < 1) {
            return 'Serial ini gratis.';
        }

        if ($this->access->ownsStory($user, $story)) {
            return 'Serial ini sudah ada di pustaka Anda.';
        }

        $author = $story->channel->user;
        $price = $story->price;

        DB::transaction(function () use ($user, $story, $author, $price): void {
            $owned = Purchase::query()
                ->where('user_id', $user->id)
                ->where('story_id', $story->id)
                ->lockForUpdate()
                ->exists();

            if ($owned) {
                return;
            }

            $charged = $this->wallets->debit(
                $user,
                $price,
                'Beli serial '.$story->title,
                'purchase:story:'.$story->id.':user:'.$user->id,
                'story:'.$story->id,
            );

            if (! $charged) {
                return;
            }

            Purchase::query()->create([
                'user_id' => $user->id,
                'story_id' => $story->id,
                'amount' => $price,
            ]);

            $this->share($author, $price, 'Pembelian '.$story->title, $story->id, $story->channel_id);
        });

        return 'Pembelian berhasil. Akses permanen sudah aktif.';
    }

    public function subscribe(User $user, Channel $channel): string
    {
        if ($channel->status !== 'published') {
            abort(404);
        }

        $channel = $channel->resolvePublicPrimary();
        $channel->loadMissing('user.authorProfile');
        $price = SiteConfig::subscriptionPrice();
        $days = SiteConfig::subscriptionDays();

        DB::transaction(function () use ($user, $channel, $price, $days): void {
            $current = Subscription::query()
                ->where('user_id', $user->id)
                ->whereIn('channel_id', Channel::query()->where('user_id', $channel->user_id)->select('id'))
                ->lockForUpdate()
                ->latest('ends_at')
                ->first();

            $start = now();

            if ($current && $current->ends_at->isFuture()) {
                $start = $current->ends_at->copy();
            }

            $ends = $start->copy()->addDays($days);

            $charged = $this->wallets->debit(
                $user,
                $price,
                'Langganan penulis '.$channel->authorName(),
                'sub:'.$user->id.':'.$channel->id.':'.$ends->timestamp,
                'channel:'.$channel->id,
            );

            if (! $charged) {
                return;
            }

            Subscription::query()->create([
                'user_id' => $user->id,
                'channel_id' => $channel->id,
                'starts_at' => $current && $current->ends_at->isFuture() ? $current->ends_at : now(),
                'ends_at' => $ends,
                'amount' => $price,
            ]);

            $this->share($channel->user, $price, 'Langganan '.$channel->name, null, $channel->id);
        });

        return 'Langganan aktif selama '.SiteConfig::subscriptionDays().' hari.';
    }

    private function share(User $author, int $gross, string $description, ?int $storyId, ?int $channelId): void
    {
        $percent = SiteConfig::authorSplitPercent();
        $authorAmount = (int) floor($gross * $percent / 100);

        RevenueShare::query()->create([
            'user_id' => $author->id,
            'story_id' => $storyId,
            'channel_id' => $channelId,
            'description' => $description,
            'gross' => $gross,
            'author_amount' => $authorAmount,
            'platform_amount' => $gross - $authorAmount,
            'available_at' => now()->addDays(SiteConfig::holdDays()),
        ]);
    }
}
