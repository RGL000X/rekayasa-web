<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $tenant;

    protected Room $room;

    protected Resident $resident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = User::factory()->tenant()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'number' => 'A01']);
        $this->resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Resident::STATUS_ACTIVE]);
    }

    protected int $invoiceSeq = 0;

    protected function invoice(string $dueDate, string $status = 'unpaid', ?Resident $resident = null): Invoice
    {
        // period_start unik per resident (unik resident+period_start); tidak relevan untuk pengingat (due_date).
        $periodStart = Carbon::parse($dueDate)->addDays(++$this->invoiceSeq);

        return Invoice::factory()->create([
            'resident_id' => ($resident ?? $this->resident)->id, 'total_amount' => 1000000, 'rent_amount' => 1000000,
            'status' => $status, 'due_date' => $dueDate,
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end' => $periodStart->copy()->addMonthNoOverflow()->format('Y-m-d'),
            'issue_date' => $periodStart->format('Y-m-d'),
        ]);
    }

    /** @test */
    public function reminds_h3_h1_and_overdue_for_unpaid_invoices_only(): void
    {
        $today = Carbon::parse('2026-12-10');

        $this->invoice('2026-12-13'); // H-3
        $this->invoice('2026-12-11'); // H-1
        $this->invoice('2026-12-09'); // overdue (kemarin)
        $this->invoice('2026-12-20'); // belum jatuh tempo
        $this->invoice('2026-12-13', 'paid'); // lunas → tidak diperingatkan

        $this->artisan('kost:remind-due-payments', ['--date' => '2026-12-10'])->assertSuccessful();

        $types = DatabaseNotification::where('notifiable_id', $this->tenant->id)->get()->map(fn ($n) => data_get($n->data, 'type'))->sort()->values()->all();

        $this->assertContains('reminder_h3', $types);
        $this->assertContains('reminder_h1', $types);
        $this->assertContains('overdue', $types);
        $this->assertCount(3, $types); // tidak ada untuk non-due / paid
    }

    /** @test */
    public function reminder_is_not_duplicated_on_rerun(): void
    {
        $this->invoice('2026-12-13'); // H-3

        $this->artisan('kost:remind-due-payments', ['--date' => '2026-12-10'])->assertSuccessful();
        $count1 = DatabaseNotification::count();
        $this->assertGreaterThan(0, $count1);

        $this->artisan('kost:remind-due-payments', ['--date' => '2026-12-10'])->assertSuccessful();
        $this->assertSame($count1, DatabaseNotification::count()); // tidak duplikat
    }

    /** @test */
    public function h3_h1_skip_invoices_with_pending_payment(): void
    {
        $invoice = $this->invoice('2026-12-13'); // H-3
        Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $this->tenant->id, 'status' => 'pending', 'amount' => 1000000, 'method' => 'transfer']);

        $this->artisan('kost:remind-due-payments', ['--date' => '2026-12-10'])->assertSuccessful();

        $types = DatabaseNotification::get()->map(fn ($n) => data_get($n->data, 'type'));
        $this->assertNotContains('reminder_h3', $types); // pembayaran menunggu verifikasi → tidak pengingat H-3
    }

    /** @test */
    public function booking_approved_and_rejected_send_in_app_notifications(): void
    {
        $user = User::factory()->tenant()->create([
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ]);
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => $this->room->building_id, 'status' => 'available']);
        $start = Carbon::parse('2026-12-15');

        $booking = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $user->id, 'status' => 'pending',
            'start_date' => $start->format('Y-m-d'), 'end_date' => $start->copy()->addMonthNoOverflow()->format('Y-m-d')]);

        $this->actingAs($admin)->post(route('admin.bookings.approve', $booking));
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $user->id]);

        // reject pending baru
        $booking2 = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $user->id, 'status' => 'pending',
            'start_date' => $start->copy()->addYears(1)->format('Y-m-d'), 'end_date' => $start->copy()->addYears(1)->addMonthNoOverflow()->format('Y-m-d')]);
        $this->actingAs($admin)->post(route('admin.bookings.reject', $booking2));
        $types = DatabaseNotification::where('notifiable_id', $user->id)->get()->map(fn ($n) => data_get($n->data, 'type'));
        $this->assertContains('booking_approved', $types);
        $this->assertContains('booking_rejected', $types);
    }

    /** @test */
    public function payment_accepted_and_rejected_send_notifications(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = $this->invoice('2026-12-31');
        $payment = Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $this->tenant->id, 'status' => 'pending', 'amount' => 1000000, 'method' => 'transfer']);

        $this->actingAs($admin)->post(route('admin.pembayaran.verify', $payment));
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $this->tenant->id]);

        $payment2 = Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $this->tenant->id, 'status' => 'pending', 'amount' => 1000000, 'method' => 'transfer',
        ]);
        $this->actingAs($admin)->post(route('admin.pembayaran.reject', $payment2), ['rejection_reason' => 'x']);

        $types = DatabaseNotification::where('notifiable_id', $this->tenant->id)->get()->map(fn ($n) => data_get($n->data, 'type'));
        $this->assertContains('payment_accepted', $types);
        $this->assertContains('payment_rejected', $types);
    }

    /** @test */
    public function complaint_new_to_admin_and_status_to_owner(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->tenant)->post(route('tenant.keluhan.store'), ['title' => 'AC rusak', 'description' => 'Tidak dingin']);

        // Should KF-14: keluhan baru ke admin
        $adminNotification = DatabaseNotification::where('notifiable_id', $admin->id)->firstOrFail();
        $this->assertSame('complaint_new', data_get($adminNotification->data, 'type'));
        $this->assertSame(route('admin.keluhan.show', Complaint::firstOrFail()), data_get($adminNotification->data, 'link'));

        $complaint = Complaint::firstOrFail();

        $this->actingAs($admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'processing']);
        $types = DatabaseNotification::where('notifiable_id', $this->tenant->id)->get()->map(fn ($n) => data_get($n->data, 'type'));
        $this->assertContains('complaint_status', $types); // status keluhan ke penghuni
    }

    /** @test */
    public function new_booking_and_payment_submissions_notify_every_admin(): void
    {
        $admins = User::factory()->count(2)->admin()->create();
        $applicant = User::factory()->prospective()->create();
        $availableRoom = Room::factory()->create([
            'building_id' => Building::factory()->create()->id,
            'number' => 'B02',
            'status' => Room::STATUS_AVAILABLE,
        ]);
        $startDate = Carbon::today()->addDays(3);

        $this->actingAs($applicant)->post(route('booking.store', $availableRoom), [
            'start_date' => $startDate->format('Y-m-d'),
        ])->assertRedirect();

        $booking = Booking::where('user_id', $applicant->id)->firstOrFail();
        foreach ($admins as $admin) {
            $notification = DatabaseNotification::where('notifiable_id', $admin->id)->firstOrFail();
            $this->assertSame('booking_pending', data_get($notification->data, 'type'));
            $this->assertSame(route('admin.bookings.show', $booking), data_get($notification->data, 'link'));
        }

        $invoice = $this->invoice(Carbon::today()->addDays(10)->format('Y-m-d'));
        $this->actingAs($this->tenant)->post(route('tenant.payments.store', $invoice), [
            'method' => Payment::METHOD_CASH,
            'amount' => 1000000,
            'paid_at' => Carbon::today()->format('Y-m-d'),
        ])->assertRedirect(route('tenant.payments'));

        foreach ($admins as $admin) {
            $notification = $admin->notifications()->get()
                ->first(fn (DatabaseNotification $item): bool => data_get($item->data, 'type') === 'payment_pending');
            $this->assertInstanceOf(DatabaseNotification::class, $notification);
            $this->assertSame(route('admin.pembayaran.index'), data_get($notification->data, 'link'));
        }

        $this->actingAs($admins->first())->getJson(route('notifications.feed'))
            ->assertJsonFragment([
                'type' => 'booking_pending',
                'type_label' => 'Pemesanan baru',
                'icon' => 'bi-calendar-plus-fill',
            ])
            ->assertJsonFragment([
                'type' => 'payment_pending',
                'type_label' => 'Pembayaran menunggu verifikasi',
                'icon' => 'bi-credit-card-fill',
            ]);
    }

    /** @test */
    public function notifications_page_shows_only_own_and_mark_read(): void
    {
        app(NotificationService::class)->send($this->tenant, 'test', 'Judul X', 'Pesan Y', null, 'k1');
        app(NotificationService::class)->send(User::factory()->tenant()->create(), 'test', 'Judul Lain', 'Pesan Z');

        // guest
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $this->actingAs($this->tenant)->get(route('notifications.index'))->assertOk()
            ->assertSee('Judul X')->assertDontSee('Judul Lain')
            ->assertSee('data-dynamic-list-pagination', false);

        $notification = DatabaseNotification::where('notifiable_id', $this->tenant->id)->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($this->tenant)->post(route('notifications.read', $notification->id));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    /** @test */
    public function notifications_page_keeps_the_dashboard_layout_for_each_account_role(): void
    {
        $admin = User::factory()->admin()->create();
        $prospective = User::factory()->prospective()->create();

        $this->actingAs($admin)->get(route('notifications.index'))->assertOk()
            ->assertSee('admin-shell', false)
            ->assertSee('Navigasi admin')
            ->assertSee('kost-notification-page-hero', false)
            ->assertSee('kost-notification-page-empty', false)
            ->assertDontSee('Navigasi utama');

        $this->actingAs($this->tenant)->get(route('notifications.index'))->assertOk()
            ->assertSee('tenant-shell', false)
            ->assertSee('Menu penghuni')
            ->assertDontSee('Navigasi utama');

        $this->actingAs($prospective)->get(route('notifications.index'))->assertOk()
            ->assertSee('Dashboard', false)
            ->assertSee('id="notificationModal"', false);
    }

    /** @test */
    public function popup_and_live_feed_are_available_in_each_account_dashboard(): void
    {
        $users = [
            [$this->tenant, route('tenant.dashboard'), 'tenant-shell'],
            [User::factory()->prospective()->create(), route('prospective.dashboard'), 'kost-navbar'],
            [User::factory()->admin()->create(), route('admin.dashboard'), 'admin-shell'],
        ];

        foreach ($users as [$user, $dashboard, $layout]) {
            app(NotificationService::class)->send($user, 'test', 'Popup '.$user->role, 'Notifikasi untuk '.$user->role);

            $html = $this->actingAs($user)->get($dashboard)->assertOk()->getContent();

            $this->assertStringContainsString($layout, $html);
            $this->assertSame(1, substr_count($html, 'data-notification-root'), $user->role);
            $this->assertSame(1, substr_count($html, 'id="notificationModal"'), $user->role);
            $this->assertSame(1, substr_count($html, 'id="notificationToasts"'), $user->role);
            $this->assertStringContainsString('data-notification-toggle', $html);
            $this->assertStringContainsString('data-notification-close', $html);

            $this->actingAs($user)->getJson(route('notifications.feed'))
                ->assertOk()
                ->assertJsonPath('unreadCount', 1)
                ->assertJsonFragment(['title' => 'Popup '.$user->role]);
        }
    }

    /** @test */
    public function notification_feed_and_menu_show_own_notifications_with_live_popup_hooks(): void
    {
        app(NotificationService::class)->send($this->tenant, 'payment_accepted', 'Pembayaran diterima', 'Tagihan sudah diverifikasi.', route('tenant.payments'));
        app(NotificationService::class)->send($this->tenant, 'reminder_h1', 'Tagihan jatuh tempo', 'Sisa 1 hari.', route('tenant.payments.create', ['invoice' => 1]));
        app(NotificationService::class)->send(User::factory()->tenant()->create(), 'test', 'Milik orang lain', 'Rahasia');

        $notification = DatabaseNotification::where('notifiable_id', $this->tenant->id)->get()
            ->first(fn (DatabaseNotification $item): bool => data_get($item->data, 'title') === 'Pembayaran diterima');

        $this->assertInstanceOf(DatabaseNotification::class, $notification);

        $response = $this->actingAs($this->tenant)->getJson(route('notifications.feed'))->assertOk();
        $response->assertJsonPath('unreadCount', 2)
            ->assertJsonCount(2, 'notifications')
            ->assertJsonFragment(['title' => 'Pembayaran diterima'])
            ->assertJsonFragment(['title' => 'Tagihan jatuh tempo'])
            ->assertJsonMissing(['title' => 'Milik orang lain']);

        $this->actingAs($this->tenant)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('data-notification-root', false)
            ->assertSee('data-notification-storage-key="emkost:notifications:'.$this->tenant->id.'"', false)
            ->assertSee('data-notification-toggle', false)
            ->assertSee('data-notification-list', false)
            ->assertSee('notificationToasts', false)
            ->assertSee('kost-notification-modal-icon', false)
            ->assertSee('kost-notification-empty', false)
            ->assertSee('Pembayaran diterima')
            ->assertSee('id="profileDropdown"', false)
            ->assertSee('kost-profile-menu-header', false)
            ->assertSee('Akses cepat')
            ->assertSee('Keluar dari akun')
            ->assertSee('id="notificationModal"', false)
            ->assertSee('data-notification-toggle', false)
            ->assertSee('data-notification-close', false)
            ->assertSee('bi-x-lg', false)
            ->assertSee('Notifikasi')
            ->assertDontSee('Besarkan')
            ->assertDontSee('Kecilkan')
            ->assertSee(route('notifications.open', $notification->id), false);
    }

    /** @test */
    public function opening_notification_marks_read_and_redirects_to_its_safe_target(): void
    {
        app(NotificationService::class)->send($this->tenant, 'payment_accepted', 'Pembayaran diterima', 'Lunas', route('tenant.payments'));
        $notification = DatabaseNotification::where('notifiable_id', $this->tenant->id)->firstOrFail();

        $response = $this->actingAs($this->tenant)->post(route('notifications.open', $notification->id));

        $response->assertRedirect(route('tenant.payments'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    /** @test */
    public function opening_notification_without_link_returns_to_the_role_dashboard(): void
    {
        $users = [
            [$this->tenant, route('tenant.dashboard')],
            [User::factory()->admin()->create(), route('admin.dashboard')],
            [User::factory()->prospective()->create(), route('prospective.dashboard')],
        ];

        foreach ($users as [$user, $dashboard]) {
            app(NotificationService::class)->send($user, 'test', 'X', 'Y');
            $notification = DatabaseNotification::where('notifiable_id', $user->id)->latest()->firstOrFail();

            $this->actingAs($user)->from(route('notifications.index'))
                ->post(route('notifications.open', $notification->id))
                ->assertRedirect($dashboard);
        }
    }

    /** @test */
    public function admin_action_notifications_open_their_management_pages_when_links_are_missing_or_stale(): void
    {
        $admin = User::factory()->admin()->create();
        $dashboard = route('admin.dashboard', [], false);
        $cases = [
            ['payment_pending', null, route('admin.pembayaran.index', [], false)],
            ['payment_pending', $dashboard, route('admin.pembayaran.index', [], false)],
            ['account_verification_pending', null, route('admin.penghuni.index', [], false).'#calon-penghuni-terdaftar'],
            ['account_verification_pending', $dashboard, route('admin.penghuni.index', [], false).'#calon-penghuni-terdaftar'],
            ['booking_pending', null, route('admin.bookings.index', [], false)],
            ['booking_pending', $dashboard, route('admin.bookings.index', [], false)],
            ['complaint_new', null, route('admin.keluhan.index', [], false)],
            ['complaint_new', $dashboard, route('admin.keluhan.index', [], false)],
        ];

        foreach ($cases as $index => [$type, $link, $expectedTarget]) {
            $message = 'management-target-'.$index;
            app(NotificationService::class)->send($admin, $type, 'Notifikasi', $message, $link);
            $notification = $admin->notifications()->get()
                ->first(fn (DatabaseNotification $item): bool => data_get($item->data, 'message') === $message);

            $this->assertInstanceOf(DatabaseNotification::class, $notification);
            $this->actingAs($admin)->post(route('notifications.open', $notification->id))
                ->assertRedirect($expectedTarget);
        }
    }

    /** @test */
    public function admin_action_notifications_keep_valid_deep_links(): void
    {
        $admin = User::factory()->admin()->create();
        $targets = [
            ['account_verification_pending', route('admin.penghuni.verify', $this->tenant, false)],
            ['booking_pending', route('admin.bookings.show', 123, false)],
            ['complaint_new', route('admin.keluhan.show', 123, false)],
        ];

        foreach ($targets as $index => [$type, $target]) {
            $message = 'deep-link-'.$index;
            app(NotificationService::class)->send($admin, $type, 'Notifikasi', $message, $target);
            $notification = $admin->notifications()->get()
                ->first(fn (DatabaseNotification $item): bool => data_get($item->data, 'message') === $message);

            $this->assertInstanceOf(DatabaseNotification::class, $notification);
            $this->actingAs($admin)->post(route('notifications.open', $notification->id))
                ->assertRedirect($target);
        }
    }

    /** @test */
    public function opening_notification_rejects_external_or_unsafe_targets(): void
    {
        foreach (['https://evil.example/phish', 'javascript:alert(1)', '//evil.example/path'] as $link) {
            app(NotificationService::class)->send($this->tenant, 'test', 'X', 'Y', $link);
        }

        $notifications = DatabaseNotification::where('notifiable_id', $this->tenant->id)->get();

        foreach ($notifications as $notification) {
            $this->actingAs($this->tenant)->post(route('notifications.open', $notification->id))
                ->assertRedirect(route('tenant.dashboard'));
        }
    }

    /** @test */
    public function admin_is_not_sent_to_tenant_pages_for_old_or_misdirected_notifications(): void
    {
        $admin = User::factory()->admin()->create();
        $adminNotifications = app(NotificationService::class);

        $adminNotifications->send($admin, 'test', 'Dashboard', 'X', route('tenant.dashboard', [], false));
        $adminNotifications->send($admin, 'test', 'Keluhan', 'X', route('tenant.keluhan.show', ['complaint' => 123], false));
        $adminNotifications->send($admin, 'test', 'Pembayaran', 'X', route('tenant.payments', [], false));

        $notifications = DatabaseNotification::where('notifiable_id', $admin->id)->get();

        $expectedTargets = [
            'Dashboard' => route('admin.dashboard', [], false),
            'Keluhan' => route('admin.keluhan.show', ['complaint' => 123], false),
            'Pembayaran' => route('admin.pembayaran.index', [], false),
        ];

        foreach ($notifications as $notification) {
            $title = data_get($notification->data, 'title');
            $this->actingAs($admin)->post(route('notifications.open', $notification->id))
                ->assertRedirect($expectedTargets[$title]);
        }
    }

    /** @test */
    public function cannot_mark_read_others_notification(): void
    {
        $other = User::factory()->tenant()->create();
        app(NotificationService::class)->send($other, 'test', 'X', 'Y');
        $notification = DatabaseNotification::where('notifiable_id', $other->id)->firstOrFail();

        $this->actingAs($this->tenant)->post(route('notifications.read', $notification->id))->assertForbidden();
    }

    /** @test */
    public function cannot_open_others_notification(): void
    {
        $other = User::factory()->tenant()->create();
        app(NotificationService::class)->send($other, 'test', 'X', 'Y', route('tenant.dashboard'));
        $notification = DatabaseNotification::where('notifiable_id', $other->id)->firstOrFail();

        $this->actingAs($this->tenant)->post(route('notifications.open', $notification->id))->assertForbidden();
        $this->assertNull($notification->fresh()->read_at);
    }

    /** @test */
    public function mark_all_read(): void
    {
        app(NotificationService::class)->send($this->tenant, 'a', 'A', 'B');
        app(NotificationService::class)->send($this->tenant, 'c', 'C', 'D');

        $this->actingAs($this->tenant)->post(route('notifications.read-all'));
        $this->assertSame(0, $this->tenant->unreadNotifications()->count());
    }
}
