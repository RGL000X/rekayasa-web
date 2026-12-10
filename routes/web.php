<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProspectiveController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

// Halaman publik (tanpa autentikasi).
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/kamar', [PublicController::class, 'rooms'])->name('kamar.index');
Route::get('/kamar/{room}', [PublicController::class, 'room'])->name('kamar.show');
Route::get('/lokasi', [PublicController::class, 'location'])->name('location');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/complaints/{complaint}/photo', [PrivateFileController::class, 'complaintPhoto'])->name('complaints.photo');

    // Pengajuan booking (E.1); kamar + tanggal divalidasi; cek bentrok; status pending.
    Route::get('/kamar/{room}/booking', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/kamar/{room}/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('booking.show');

    // Area per peran; otorisasi ditegakkan + per-operasi policy untuk aksi selanjutnya (D/E/F/G/H).
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        // Dashboard admin/pemilik (H.3); KPI + ketersediaan kamar + ringkasan pembayaran + tindakan; data aktual.
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Pengelolaan kamar (D.3); otorisasi per operasi via Policy.
        Route::resource('kamar', RoomController::class)->parameters(['kamar' => 'room']);

        // Tinjau booking (E.2); re-cek bentrok; transaksional; cegah persetujuan ganda.
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/approve', [AdminBookingController::class, 'approve'])->name('bookings.approve');
        Route::post('/bookings/{booking}/reject', [AdminBookingController::class, 'reject'])->name('bookings.reject');

        // Penghuni + hubungan penghuni-kamar (E.3); konsistensi; riwayat tidak dihapus.
        Route::get('/penghuni', [ResidentController::class, 'index'])->name('penghuni.index');
        Route::get('/penghuni/create', [ResidentController::class, 'create'])->name('penghuni.create');
        Route::post('/penghuni', [ResidentController::class, 'store'])->name('penghuni.store');
        Route::get('/penghuni/{user}/verify', [ResidentController::class, 'verify'])->name('penghuni.verify');
        Route::post('/penghuni/{user}/ktp/valid', [ResidentController::class, 'ktpValid'])->name('penghuni.ktp.valid');
        Route::post('/penghuni/{user}/ktp/invalid', [ResidentController::class, 'ktpInvalid'])->name('penghuni.ktp.invalid');
        Route::get('/penghuni/{resident}', [ResidentController::class, 'show'])->name('penghuni.show');
        Route::get('/penghuni/{resident}/edit', [ResidentController::class, 'edit'])->name('penghuni.edit');
        Route::put('/penghuni/{resident}', [ResidentController::class, 'update'])->name('penghuni.update');
        Route::post('/penghuni/{resident}/end', [ResidentController::class, 'end'])->name('penghuni.end');
        Route::post('/penghuni/{resident}/nonaktifkan', [ResidentController::class, 'deactivate'])->name('penghuni.deactivate');
        Route::post('/penghuni/{resident}/usir', [ResidentController::class, 'evict'])->name('penghuni.evict');

        // Tagihan + periode (F.1); generate bulanan; tidak duplikat.
        Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices/generate', [AdminInvoiceController::class, 'generate'])->name('invoices.generate');

        // Verifikasi pembayaran (F.3); pending→accepted|rejected; alasan; invoice konsisten; riwayat tidak dihapus.
        Route::get('/pembayaran', [AdminPaymentController::class, 'index'])->name('pembayaran.index');
        Route::post('/pembayaran/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('pembayaran.verify');
        Route::post('/pembayaran/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('pembayaran.reject');

        // Keluhan admin (G.1); status Diajukan→Diproses→Selesai; riwayat penanganan.
        Route::get('/keluhan', [AdminComplaintController::class, 'index'])->name('keluhan.index');
        Route::get('/keluhan/{complaint}', [AdminComplaintController::class, 'show'])->name('keluhan.show');
        Route::put('/keluhan/{complaint}', [AdminComplaintController::class, 'update'])->name('keluhan.update');

        // Laporan keuangan perminggu/perbulan/per 6 bulan/pertahun (H.4); filter periode; akses admin/pemilik.
        Route::get('/laporan', [AdminReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-excel', [AdminReportController::class, 'export'])->name('laporan.export');
    });

    Route::middleware('role:tenant')->prefix('tenant')->name('tenant.')->group(function () {
        // Dashboard penghuni (H.2); kamar, tagihan/jatuh tempo, riwayat ringkas, keluhan, notifikasi.
        Route::get('/dashboard', [TenantController::class, 'dashboard'])->name('dashboard');

        // Konfirmasi pembayaran oleh penghuni (F.2); hanya tagihan sendiri; bukti privat; status pending.
        Route::get('/invoices/{invoice}/payment', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/invoices/{invoice}/payment', [PaymentController::class, 'store'])->name('payments.store');

        // Status tagihan + riwayat transaksi penghuni (F.4); hanya data milik sendiri.
        Route::get('/payments', [PaymentController::class, 'payments'])->name('payments');
        Route::get('/riwayat', [PaymentController::class, 'riwayat'])->name('riwayat');

        // Keluhan penghuni (G.1); kamar otomatis; hanya data sendiri.
        Route::get('/keluhan', [ComplaintController::class, 'index'])->name('keluhan.index');
        Route::get('/keluhan/create', [ComplaintController::class, 'create'])->name('keluhan.create');
        Route::post('/keluhan', [ComplaintController::class, 'store'])->name('keluhan.store');
        Route::get('/keluhan/{complaint}', [ComplaintController::class, 'show'])->name('keluhan.show');
    });

    Route::middleware('role:prospective')->prefix('prospective')->name('prospective.')->group(function () {
        // Dashboard calon penghuni (H.1); informasi kamar + pengajuan milik sendiri + status.
        Route::get('/dashboard', [ProspectiveController::class, 'dashboard'])->name('dashboard');
    });

    // Notifikasi in-app (G.2); hanya milik sendiri; tanpa kanal eksternal.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // File privat berotorisasi (bukan direktori publik).
    Route::get('/id-card/{user}', [PrivateFileController::class, 'idCard'])
        ->can('viewIdCard', 'user')
        ->name('user.id-card');

    Route::get('/id-card/{user}/download', [PrivateFileController::class, 'idCardDownload'])
        ->can('viewIdCard', 'user')
        ->name('user.id-card.download');

    Route::get('/payments/{payment}/proof', [PrivateFileController::class, 'paymentProof'])
        ->can('viewProof', 'payment')
        ->name('payment.proof');
});
