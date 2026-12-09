<?php

namespace Tests\Unit;

use App\Support\StatusLabels;
use PHPUnit\Framework\TestCase;

class StatusLabelsTest extends TestCase
{
    /** @test */
    public function roles_and_account_statuses_are_indonesian(): void
    {
        $this->assertSame('Calon penghuni', StatusLabels::role('prospective'));
        $this->assertSame('Penghuni', StatusLabels::role('tenant'));
        $this->assertSame('Admin', StatusLabels::role('admin'));
    }

    /** @test */
    public function room_status_labels_are_indonesian_and_consistent(): void
    {
        $this->assertSame('Tersedia', StatusLabels::room('available'));
        $this->assertSame('Dipesan', StatusLabels::room('booked'));
        $this->assertSame('Terisi', StatusLabels::room('occupied'));
        $this->assertSame('Perbaikan', StatusLabels::room('maintenance'));
    }

    /** @test */
    public function booking_status_labels_are_indonesian(): void
    {
        $this->assertSame('Menunggu persetujuan', StatusLabels::booking('pending'));
        $this->assertSame('Disetujui', StatusLabels::booking('approved'));
        $this->assertSame('Ditolak', StatusLabels::booking('rejected'));
        $this->assertSame('Dibatalkan', StatusLabels::booking('cancelled'));
    }

    /** @test */
    public function payment_and_invoice_status_labels_are_indonesian(): void
    {
        $this->assertSame('Menunggu verifikasi', StatusLabels::payment('pending'));
        $this->assertSame('Diterima', StatusLabels::payment('accepted'));
        $this->assertSame('Ditolak', StatusLabels::payment('rejected'));

        $this->assertSame('Belum dibayar', StatusLabels::invoice('unpaid'));
        $this->assertSame('Lunas', StatusLabels::invoice('paid'));

        $this->assertSame('Belum dibayar', StatusLabels::paymentFlow('belum_dibayar'));
        $this->assertSame('Menunggu verifikasi', StatusLabels::paymentFlow('menunggu_verifikasi'));
        $this->assertSame('Ditolak', StatusLabels::paymentFlow('ditolak'));
        $this->assertSame('Terlambat', StatusLabels::paymentFlow('terlambat'));
        $this->assertSame('Lunas', StatusLabels::paymentFlow('lunas'));
    }

    /** @test */
    public function payment_methods_resident_and_complaint_statuses_are_indonesian(): void
    {
        $this->assertSame('Transfer', StatusLabels::paymentMethod('transfer'));
        $this->assertSame('Tunai', StatusLabels::paymentMethod('cash'));

        $this->assertSame('Aktif', StatusLabels::resident('active'));
        $this->assertSame('Berakhir', StatusLabels::resident('ended'));

        $this->assertSame('Diajukan', StatusLabels::complaint('submitted'));
        $this->assertSame('Diproses', StatusLabels::complaint('processing'));
        $this->assertSame('Selesai', StatusLabels::complaint('resolved'));
    }

    /** @test */
    public function ktp_verification_statuses_are_indonesian(): void
    {
        $this->assertSame('Sudah diverifikasi', StatusLabels::verification(true));
        $this->assertSame('Belum diverifikasi', StatusLabels::verification(false));
    }

    /** @test */
    public function empty_and_unknown_statuses_do_not_leak_database_keys(): void
    {
        $this->assertSame('—', StatusLabels::room(null));
        $this->assertSame('—', StatusLabels::payment(''));
        $this->assertSame('Tidak diketahui', StatusLabels::booking('approvedd'));
        $this->assertSame('Tidak diketahui', StatusLabels::role('prospectivee'));
    }
}
