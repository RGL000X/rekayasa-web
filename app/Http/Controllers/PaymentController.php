<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(protected NotificationService $notifications) {}

    /** Form konfirmasi pembayaran penghuni; hanya tagihan sendiri. */
    public function create(Invoice $invoice): View
    {
        $this->authorize('create', Payment::class);
        $this->ensureOwnInvoice($invoice);
        $this->ensureInvoicePayable($invoice);

        return view('tenant.payment', [
            'invoice' => $invoice->load(['resident.room.building', 'resident.user']),
            'total' => (float) $invoice->total_amount,
        ]);
    }

    /** Simpan konfirmasi pembayaran; status pending; bukti privat; validasi nominal/tanggal/metode; anti duplikat. */
    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('create', Payment::class);
        $this->ensureOwnInvoice($invoice);
        $this->ensureInvoicePayable($invoice);

        $method = $request->input('method');

        $rules = [
            'method' => ['required', Rule::in([Payment::METHOD_TRANSFER, Payment::METHOD_CASH])],
            // Nominal divalidasi; tidak bisa diset ke field status/verified; nominal bukan dari invoice otomatis saja.
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'sender_name' => [Rule::requiredIf($method === Payment::METHOD_TRANSFER), 'nullable', 'string', 'max:255'],
            // Bukti transfer wajib; file privat; tipe + ukuran dibatasi. Tunai tidak wajib bukti.
            'proof' => [Rule::requiredIf($method === Payment::METHOD_TRANSFER), 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];

        $validated = $request->validate($rules, [
            'method.required' => 'Pilih metode pembayaran yang digunakan.',
            'method.in' => 'Pilih metode pembayaran transfer atau tunai.',
            'amount.required' => 'Isi nominal pembayaran.',
            'amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'amount.min' => 'Nominal pembayaran harus lebih dari Rp 0.',
            'paid_at.required' => 'Isi tanggal pembayaran.',
            'paid_at.date' => 'Tanggal pembayaran tidak valid.',
            'paid_at.before_or_equal' => 'Tanggal pembayaran tidak boleh melewati hari ini.',
            'sender_name.required' => 'Isi nama yang tercantum sebagai pengirim transfer.',
            'sender_name.string' => 'Nama pengirim harus berupa teks.',
            'sender_name.max' => 'Nama pengirim tidak boleh lebih dari 255 karakter.',
            'proof.required' => 'Unggah bukti transfer. File ini wajib untuk pembayaran melalui transfer.',
            'proof.file' => 'Bukti transfer harus berupa file yang valid.',
            'proof.mimes' => 'Format bukti transfer harus JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ], [
            'method' => 'metode pembayaran',
            'amount' => 'nominal pembayaran',
            'paid_at' => 'tanggal pembayaran',
            'sender_name' => 'nama pengirim',
            'proof' => 'bukti transfer',
        ]);

        $proofPath = null;
        if ($request->hasFile('proof')) {
            $proofPath = $request->file('proof')->store('payment-proofs', 'local'); // PRIVAT, bukan 'public'
        }

        try {
            $payment = DB::transaction(function () use ($request, $invoice, $validated, $proofPath) {
                // Lock tagihan; re-cek tidak lunas & tidak ada pembayaran pending (anti konfirmasi ganda).
                /** @var Invoice $locked */
                $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                abort_if($locked->status === Invoice::STATUS_PAID, 422, 'Tagihan sudah lunas.');

                if (Payment::where('invoice_id', $locked->id)->where('status', Payment::STATUS_PENDING)->exists()) {
                    abort(422, 'Sudah ada pembayaran menunggu verifikasi untuk tagihan ini.');
                }

                return Payment::create([
                    'invoice_id' => $locked->id,
                    'user_id' => $request->user()->id, // pemilik, bukan dari input
                    'amount' => $validated['amount'],
                    'method' => $validated['method'],
                    'paid_at' => Carbon::parse($validated['paid_at'])->format('Y-m-d'),
                    'sender_name' => $validated['method'] === Payment::METHOD_TRANSFER ? ($validated['sender_name'] ?? null) : null,
                    'proof_path' => $proofPath,
                    'status' => Payment::STATUS_PENDING, // menunggu verifikasi (F.3)
                    // status verifikasi/admin TIDAK bisa diset dari input
                ]);
            });
        } catch (\Throwable $e) {
            if ($proofPath) {
                Storage::disk('local')->delete($proofPath); // jangan tinggalkan bukti menggantung
            }
            throw $e;
        }

        $payment->load('user', 'invoice.resident.room');
        $this->notifications->sendToAdmins(
            'payment_pending',
            'Pembayaran menunggu verifikasi',
            $payment->user->name.' mengirim pembayaran sebesar Rp '.number_format((float) $payment->amount, 0, ',', '.').'.',
            route('admin.pembayaran.index'),
            'payment_pending:payment:'.$payment->id,
        );

        return redirect()->route('tenant.payments')->with('status', 'Konfirmasi pembayaran dikirim. Menunggu verifikasi pemilik.');
    }

    /** Status tagihan + tagihan penghuni; hanya data milik sendiri (F.4). */
    public function payments(): View
    {
        $invoices = $this->ownInvoices()
            ->with(['payments', 'resident.room.building'])
            ->orderByDesc('due_date')
            ->orderByDesc('period_start')
            ->get();

        return view('tenant.payments', [
            'invoices' => $invoices,
            'statuses' => $invoices->mapWithKeys(fn (Invoice $i) => [$i->id => $this->invoiceStatus($i)])->all(),
        ]);
    }

    /** Riwayat transaksi pembayaran penghuni; hanya data milik sendiri (F.4; Should KF-07). */
    public function riwayat(): View
    {
        $payments = Payment::query()
            ->where('user_id', auth()->id())
            ->with(['invoice.resident.room'])
            ->latest('paid_at')->latest()->get();

        return view('tenant.riwayat', ['payments' => $payments]);
    }

    /** @return Builder<Invoice> */
    protected function ownInvoices()
    {
        $residentIds = Resident::where('user_id', auth()->id())->pluck('id');

        return Invoice::query()->whereIn('resident_id', $residentIds);
    }

    /** Status tagihan jelas (tanpa denda). */
    public function invoiceStatus(Invoice $invoice): string
    {
        if ($invoice->status === Invoice::STATUS_PAID) {
            return 'lunas';
        }

        if ($invoice->payments->contains(fn (Payment $p) => $p->status === Payment::STATUS_PENDING)) {
            return 'menunggu_verifikasi';
        }

        // ditolak: ada pembayaran ditolak, tidak ada yang pending/accepted menutupi, belum lunas
        $hasRejected = $invoice->payments->contains(fn (Payment $p) => $p->status === Payment::STATUS_REJECTED);
        $hasAccepted = $invoice->payments->contains(fn (Payment $p) => $p->status === Payment::STATUS_ACCEPTED);
        if ($hasRejected && ! $hasAccepted && $invoice->status !== Invoice::STATUS_PAID) {
            return 'ditolak';
        }

        if ($invoice->due_date->isPast()) {
            return 'terlambat'; // jatuh tempo lewat & belum lunas; tidak ada denda otomatis
        }

        return 'belum_dibayar';
    }

    protected function ensureOwnInvoice(Invoice $invoice): void
    {
        // Hanya tagihan milik penghuni sendiri.
        $ownerId = optional($invoice->resident)->user_id;
        abort_unless($ownerId === auth()->id(), 403);
    }

    protected function ensureInvoicePayable(Invoice $invoice): void
    {
        abort_if($invoice->status === Invoice::STATUS_PAID, 422, 'Tagihan sudah lunas.');
    }
}
