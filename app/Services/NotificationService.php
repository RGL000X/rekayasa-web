<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /** Kirim notifikasi in-app. Tidak ada kanal eksternal. */
    public function send(User $user, string $type, string $title, string $message, ?string $link = null, ?string $key = null): void
    {
        $user->notify(new InAppNotification($type, $title, $message, $link, $key));
    }

    /** Kirim ke semua admin. */
    public function sendToAdmins(string $type, string $title, string $message, ?string $link = null, ?string $key = null): void
    {
        User::where('role', User::ROLE_ADMIN)->each(fn (User $admin) => $this->send($admin, $type, $title, $message, $link, $key));
    }

    /** Anti duplikat pengingat: apakah sudah ada notifikasi dengan `key` ini untuk user. */
    public function alreadySent(User $user, string $key): bool
    {
        return DB::table('notifications')
            ->where('notifiable_id', $user->id)
            ->where('notifiable_type', $user->getMorphClass())
            ->where('data', 'like', '%'.$key.'%')
            ->exists();
    }
}
