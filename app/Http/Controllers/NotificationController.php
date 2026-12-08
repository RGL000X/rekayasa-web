<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /** Notifikasi in-app milik sendiri. */
    public function index(): View
    {
        $user = auth()->user();

        return view('notifications.index', [
            'notifications' => $user->notifications()->latest()->limit(100)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Tandai satu notifikasi dibaca; hanya pemilik. */
    public function markRead(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        // Hanya notifikasi milik user sendiri.
        abort_unless((int) $notification->notifiable_id === (int) $request->user()->id, 403);

        $notification->markAsRead();

        return back();
    }

    /** Tandai semua dibaca. */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
