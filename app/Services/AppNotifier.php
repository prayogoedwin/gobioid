<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\StatusChangedNotification;
use Throwable;

class AppNotifier
{
    public function send(User $user, string $title, string $body, ?string $url = null): void
    {
        $notification = new StatusChangedNotification($title, $body, $url);

        try {
            $user->notifyNow($notification, ['database']);
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            $user->notifyNow($notification, ['mail']);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
