<?php

namespace App\Services;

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

        return Subscription::query()
            ->where('user_id', $user->id)
            ->where('channel_id', $story->channel_id)
            ->where('ends_at', '>', now())
            ->exists();
    }

    public function ownsStory(?User $user, Story $story): bool
    {
        if (! $user) {
            return false;
        }

        return Purchase::query()->where('user_id', $user->id)->where('story_id', $story->id)->exists();
    }

    public function subscribedTo(?User $user, int $channelId): bool
    {
        if (! $user) {
            return false;
        }

        return Subscription::query()
            ->where('user_id', $user->id)
            ->where('channel_id', $channelId)
            ->where('ends_at', '>', now())
            ->exists();
    }
}
