<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Episode;
use App\Models\Purchase;
use App\Models\Story;
use App\Models\Subscription;
use App\Models\User;

class AccessService
{
    public function canRead(?User $user, Story $story, Episode $episode): bool
    {
        if ($episode->isFree($story)) {
            return true;
        }

        if (! $user || $user->is_suspended) {
            return false;
        }

        if (Purchase::query()->where('user_id', $user->id)->where('story_id', $story->id)->exists()) {
            return true;
        }

        return $this->subscribedToAuthor($user, $story->channel?->user_id);
    }

    public function ownsStory(?User $user, Story $story): bool
    {
        if (! $user) {
            return false;
        }

        return Purchase::query()->where('user_id', $user->id)->where('story_id', $story->id)->exists();
    }

    public function subscribedToAuthor(?User $user, ?int $authorId): bool
    {
        return $this->activeSubscription($user, $authorId) !== null;
    }

    /**
     * Langganan berlaku untuk semua tulisan penulis, di kanal mana pun langganan itu dibeli.
     */
    public function activeSubscription(?User $user, ?int $authorId): ?Subscription
    {
        if (! $user || ! $authorId) {
            return null;
        }

        return Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('channel_id', Channel::query()->where('user_id', $authorId)->select('id'))
            ->where('ends_at', '>', now())
            ->latest('ends_at')
            ->first();
    }
}
