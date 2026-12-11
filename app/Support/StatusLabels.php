<?php

namespace App\Support;

class StatusLabels
{
    /** @var array<string, string> */
    private const ROLE_LABELS = [
        'prospective' => 'Calon penghuni',
        'tenant' => 'Penghuni',
        'admin' => 'Admin',
    ];

    /** @var array<string, string> */
    private const BOOKING_LABELS = [
        'pending' => 'Menunggu persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
    ];

    /** @var array<string, string> */
    private const PAYMENT_LABELS = [
        'pending' => 'Menunggu verifikasi',
        'accepted' => 'Diterima',
        'rejected' => 'Ditolak',
    ];

    /** @var array<string, string> */
    private const PAYMENT_FLOW_LABELS = [
        'belum_dibayar' => 'Belum dibayar',
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'lunas' => 'Lunas',
        'terlambat' => 'Terlambat',
        'ditolak' => 'Ditolak',
    ];

    /** @var array<string, string> */
    private const INVOICE_LABELS = [
        'unpaid' => 'Belum dibayar',
        'paid' => 'Lunas',
    ];

    /** @var array<string, string> */
    private const ROOM_LABELS = [
        'available' => 'Tersedia',
        'booked' => 'Dipesan',
        'occupied' => 'Terisi',
        'maintenance' => 'Perbaikan',
    ];

    /** @var array<string, string> */
    private const RESIDENT_LABELS = [
        'active' => 'Aktif',
        'ended' => 'Berakhir',
        'deactivated' => 'Nonaktifkan',
        'evicted' => 'Diusir',
    ];

    /** @var array<string, string> */
    private const COMPLAINT_LABELS = [
        'submitted' => 'Diajukan',
        'processing' => 'Diproses',
        'resolved' => 'Selesai',
    ];

    /** @var array<string, string> */
    private const PAYMENT_METHOD_LABELS = [
        'transfer' => 'Transfer',
        'cash' => 'Tunai',
    ];

    public static function role(?string $role): string
    {
        return self::label(self::ROLE_LABELS, $role);
    }

    public static function roleBadge(?string $role): string
    {
        return match ($role) {
            'tenant' => 'admin-status-success',
            'prospective' => 'admin-status-warning',
            'admin' => 'admin-status-info',
            default => 'admin-status-neutral',
        };
    }

    public static function booking(?string $status): string
    {
        return self::label(self::BOOKING_LABELS, $status);
    }

    public static function payment(?string $status): string
    {
        return self::label(self::PAYMENT_LABELS, $status);
    }

    public static function paymentFlow(?string $status): string
    {
        return self::label(self::PAYMENT_FLOW_LABELS, $status);
    }

    public static function invoice(?string $status): string
    {
        return self::label(self::INVOICE_LABELS, $status);
    }

    public static function room(?string $status): string
    {
        return self::label(self::ROOM_LABELS, $status);
    }

    public static function resident(?string $status): string
    {
        return self::label(self::RESIDENT_LABELS, $status);
    }

    public static function complaint(?string $status): string
    {
        return self::label(self::COMPLAINT_LABELS, $status);
    }

    public static function paymentMethod(?string $method): string
    {
        return self::label(self::PAYMENT_METHOD_LABELS, $method);
    }

    public static function notificationType(?string $type): string
    {
        return match ($type) {
            'booking_pending' => 'Pemesanan baru',
            'booking_approved' => 'Pemesanan disetujui',
            'booking_rejected' => 'Pemesanan ditolak',
            'id_card_verified' => 'KTP terverifikasi',
            'tenant_activated' => 'Akun menjadi penghuni',
            'payment_pending' => 'Pembayaran menunggu verifikasi',
            'payment_accepted' => 'Pembayaran diterima',
            'payment_rejected' => 'Pembayaran ditolak',
            'account_verification_pending' => 'Verifikasi akun menunggu',
            'complaint_new' => 'Keluhan baru',
            'complaint_status' => 'Status keluhan',
            'reminder_h3' => 'Pengingat jatuh tempo H-3',
            'reminder_h1' => 'Pengingat jatuh tempo H-1',
            'overdue' => 'Tagihan terlambat',
            'report_ready' => 'Laporan tersedia',
            null, '' => '—',
            default => 'Notifikasi',
        };
    }

    public static function verification(bool $verified): string
    {
        return $verified ? 'Sudah diverifikasi' : 'Belum diverifikasi';
    }

    public static function ktp(bool $uploaded): string
    {
        return $uploaded ? 'KTP terunggah' : 'KTP belum ada';
    }

    /** @param array<string, string> $labels */
    private static function label(array $labels, ?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return $labels[$value] ?? 'Tidak diketahui';
    }
}
