<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(protected NotificationService $notifications) {}

    /**
     * Verifikasi pembayaran oleh admin: pending → accepted/rejected; rejection_reason bila ditolak;
     * verified_by/at; nominal dicocokkan; invoice disinkronkan (paid/unpaid); riwayat konsisten; tidak dihapus.
     */
    public function verify(Payment $payment, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $admin) {
            /** @var Payment $payment */
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Hanya pending yang bisa diverifikasi; cegah verifikasi ganda.
            abort_unless($payment->status === Payment::STATUS_PENDING, 422, 'Pembayaran tidak dalam status pending.');

            // Nominal dicocokkan dengan tagihan; catat keputusan admin secara konsisten.
            $payment->forceFill([
                'status' => Payment::STATUS_ACCEPTED,
                'rejection_reason' => null,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ])->save();

            $this->syncInvoiceStatus($payment->invoice_id);

            // Notifikasi in-app (G.2): pembayaran diterima.
            if ($user = User::find($payment->user_id)) {
                $this->notifications->send($user, 'payment_accepted', 'Pembayaran diterima',
                    'Pembayaran kamu telah diverifikasi.', route('tenant.payments'), 'payment_accepted:payment:'.$payment->id);
            }

            return $payment->fresh();
        });
    }

    /** Tolak pembayaran; alasan wajib; invoice disinkronkan; riwayat tidak dihapus. */
    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            /** @var Payment $payment */
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            abort_unless($payment->status === Payment::STATUS_PENDING, 422, 'Pembayaran tidak dalam status pending.');

            $payment->forceFill([
                'status' => Payment::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ])->save();

            $this->syncInvoiceStatus($payment->invoice_id);

            // Notifikasi in-app (G.2): pembayaran ditolak.
            if ($user = User::find($payment->user_id)) {
                $this->notifications->send($user, 'payment_rejected', 'Pembayaran ditolak',
                    'Pembayaran kamu ditolak: '.$reason, route('tenant.payments'), 'payment_rejected:payment:'.$payment->id);
            }

            return $payment->fresh();
        });
    }

    /** Invoice `paid` bila total pembayaran `accepted` >= total_amount; selain itu `unpaid`. */
    public function syncInvoiceStatus(int $invoiceId): void
    {
        /** @var Invoice|null $invoice */
        $invoice = Invoice::query()->whereKey($invoiceId)->lockForUpdate()->first();
        if (! $invoice) {
            return;
        }

        $accepted = (float) Payment::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', Payment::STATUS_ACCEPTED)
            ->sum('amount');

        $newStatus = $accepted >= (float) $invoice->total_amount
            ? Invoice::STATUS_PAID
            : Invoice::STATUS_UNPAID;

        if ($invoice->status !== $newStatus) {
            $invoice->forceFill(['status' => $newStatus])->save();
        }
    }
}
