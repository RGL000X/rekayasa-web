<?php

namespace App\Http\Controllers;

use App\Support\StatusLabels;
use Illuminate\Http\JsonResponse;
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

    /** Notifikasi terbaru + jumlah belum dibaca untuk popup/dropdown + polling. */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = $user->notifications()->latest()->limit(30)->get()
            ->map(fn (DatabaseNotification $notification): array => $this->formatNotification($notification))
            ->values();

        return response()->json([
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Tandai satu notifikasi dibaca; hanya pemilik. */
    public function markRead(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $this->authorizeNotification($request, $notification);

        $notification->markAsRead();

        return back();
    }

    /** Buka tujuan notifikasi; hanya pemilik; tandai sudah dibaca. */
    public function open(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $this->authorizeNotification($request, $notification);

        $notification->markAsRead();

        $data = is_array($notification->data) ? $notification->data : [];
        $type = isset($data['type']) && is_string($data['type']) ? $data['type'] : null;
        $target = $this->targetForRecipient($this->safeTarget($data['link'] ?? null));

        return redirect($this->targetForAdminNotification($type, $target));
    }

    /** Tandai semua dibaca. */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    protected function authorizeNotification(Request $request, DatabaseNotification $notification): void
    {
        // Hanya notifikasi milik user sendiri.
        abort_unless((int) $notification->notifiable_id === (int) $request->user()->id, 403);
    }

    /** @return array<string, mixed> */
    protected function formatNotification(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $type = isset($data['type']) && is_string($data['type']) ? $data['type'] : null;
        $title = isset($data['title']) && is_string($data['title']) ? $data['title'] : 'Notifikasi';
        $message = isset($data['message']) && is_string($data['message']) ? $data['message'] : '';

        return [
            'id' => $notification->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'type_label' => StatusLabels::notificationType($type),
            'icon' => $this->notificationIcon($type),
            'created_at' => $notification->created_at?->format('d/m/Y H:i'),
            'created_at_human' => $notification->created_at?->diffForHumans(),
            'is_unread' => $notification->read_at === null,
            'open_url' => route('notifications.open', $notification->id),
        ];
    }

    protected function notificationIcon(?string $type): string
    {
        return match ($type) {
            'booking_pending' => 'bi-calendar-plus-fill',
            'account_verification_pending' => 'bi-person-vcard-fill',
            'id_card_verified' => 'bi-shield-check',
            'tenant_activated' => 'bi-stars',
            'booking_approved', 'payment_accepted', 'report_ready' => 'bi-check-circle-fill',
            'booking_rejected', 'payment_rejected', 'overdue' => 'bi-exclamation-triangle-fill',
            'payment_pending' => 'bi-credit-card-fill',
            'reminder_h3', 'reminder_h1' => 'bi-clock-history',
            'complaint_new' => 'bi-chat-square-text-fill',
            'complaint_status' => 'bi-tools',
            default => 'bi-bell-fill',
        };
    }

    /** Tujuan fallback mengikuti peran pengguna; tidak membuka halaman notifikasi terpisah. */
    protected function fallbackTarget(): string
    {
        $user = request()->user();

        if ($user?->isAdmin()) {
            return route('admin.dashboard', [], false);
        }

        if ($user?->isTenant()) {
            return route('tenant.dashboard', [], false);
        }

        if ($user?->isProspective()) {
            return route('prospective.dashboard', [], false);
        }

        return route('home', [], false);
    }

    /** Koreksi tautan lama/lintas peran agar notifikasi tidak membuka menu peran lain. */
    protected function targetForRecipient(string $target): string
    {
        if (! request()->user()?->isAdmin()) {
            return $target;
        }

        $parts = parse_url($target);
        $path = $this->localPath(is_array($parts) ? (string) ($parts['path'] ?? '') : '');

        if ($path === '') {
            return $target;
        }

        if ($path === '/tenant/dashboard') {
            return route('admin.dashboard', [], false);
        }

        if ($path === '/tenant/keluhan') {
            return route('admin.keluhan.index', [], false);
        }

        if (preg_match('#^/tenant/keluhan/(\d+)$#', $path, $matches) === 1) {
            return route('admin.keluhan.show', $matches[1], false);
        }

        if ($path === '/tenant/payments') {
            return route('admin.pembayaran.index', [], false);
        }

        if ($path === '/tenant/riwayat') {
            return route('admin.pembayaran.index', [], false);
        }

        if (str_starts_with($path, '/tenant/')) {
            return $this->fallbackTarget();
        }

        return $target;
    }

    /** Known admin notifications should open their management area, including older rows with stale links. */
    protected function targetForAdminNotification(?string $type, string $target): string
    {
        if (! request()->user()?->isAdmin()) {
            return $target;
        }

        $path = $this->localPath((string) (parse_url($target, PHP_URL_PATH) ?: ''));

        return match ($type) {
            'payment_pending' => route('admin.pembayaran.index', [], false),
            'account_verification_pending' => preg_match('#^/admin/penghuni/\d+/verify$#', $path) === 1
                ? $target
                : route('admin.penghuni.index', [], false).'#calon-penghuni-terdaftar',
            'booking_pending' => preg_match('#^/admin/bookings(?:/\d+)?$#', $path) === 1
                ? $target
                : route('admin.bookings.index', [], false),
            'complaint_new' => preg_match('#^/admin/keluhan(?:/\d+)?$#', $path) === 1
                ? $target
                : route('admin.keluhan.index', [], false),
            default => $target,
        };
    }

    protected function localPath(string $path): string
    {
        $basePath = rtrim(request()->getBaseUrl(), '/');

        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath.'/'))) {
            return substr($path, strlen($basePath)) ?: '/';
        }

        return $path;
    }

    /** Tujuan aman: hanya path/URL internal; fallback mengikuti peran. */
    protected function safeTarget(mixed $link): string
    {
        $fallback = $this->fallbackTarget();

        if (! is_string($link)) {
            return $fallback;
        }

        $link = trim($link);

        if ($link === '' || str_contains($link, "\n") || str_contains($link, "\r")) {
            return $fallback;
        }

        if (str_starts_with($link, '/')) {
            if (str_starts_with($link, '//') || str_starts_with($link, '/\\')) {
                return $fallback;
            }

            return $link;
        }

        $parts = parse_url($link);

        if ($parts === false) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if ($scheme === '' && $host === '') {
            return $fallback;
        }

        if (! in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        $allowedHosts = array_values(array_filter([
            request()->getHost(),
            parse_url((string) config('app.url'), PHP_URL_HOST),
        ]));

        if (! in_array($host, $allowedHosts, true)) {
            return $fallback;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        if ($path === '') {
            $path = '/';
        }

        if (! str_starts_with($path, '/')) {
            $path = '/'.$path;
        }

        if (str_starts_with($path, '//') || str_starts_with($path, '/\\')) {
            return $fallback;
        }

        return $path.$query.$fragment;
    }
}
