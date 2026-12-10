<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Complaint;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    /** KTP pengguna; hanya pemilik atau admin (lihat UserPolicy@viewIdCard). */
    public function idCard(User $user): StreamedResponse
    {
        return $this->streamPrivate($user->id_card_path, 'KTP');
    }

    /** Unduh KTP pengguna; hanya pemilik atau admin (lihat UserPolicy@viewIdCard). */
    public function idCardDownload(User $user): StreamedResponse
    {
        $idCardPath = $user->id_card_path;
        $extension = $idCardPath ? strtolower(pathinfo($idCardPath, PATHINFO_EXTENSION)) : '';
        $filename = 'KTP-'.$user->id.($extension ? '.'.$extension : '');

        return $this->downloadPrivate($idCardPath, $filename);
    }

    /** Bukti pembayaran; hanya pengirim pembayaran atau admin (lihat PaymentPolicy@viewProof). */
    public function paymentProof(Payment $payment): StreamedResponse
    {
        return $this->streamPrivate($payment->proof_path, 'Bukti pembayaran');
    }

    /** Foto keluhan; hanya pemilik keluhan atau admin yang dapat melihatnya. */
    public function complaintPhoto(Complaint $complaint): StreamedResponse
    {
        $this->authorize('view', $complaint);

        return $this->streamPrivate($complaint->photo_path, 'Foto keluhan');
    }

    protected function streamPrivate(?string $path, string $name): StreamedResponse
    {
        abort_if(empty($path), 404);

        $disk = Storage::disk('local');

        // Hanya file yang disimpan aplikasi di disk privat; cegah path traversal.
        abort_unless($disk->exists($path), 404);

        $root = realpath($disk->path('')) ?: $disk->path('');
        $real = realpath($disk->path($path));

        abort_if($real === false, 404);
        abort_unless(str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) || $real === rtrim($root, DIRECTORY_SEPARATOR), 403);

        return $disk->response($path, $name);
    }

    protected function downloadPrivate(?string $path, string $name): StreamedResponse
    {
        abort_if(empty($path), 404);

        $disk = Storage::disk('local');

        // Hanya file yang disimpan aplikasi di disk privat; cegah path traversal.
        abort_unless($disk->exists($path), 404);

        $root = realpath($disk->path('')) ?: $disk->path('');
        $real = realpath($disk->path($path));

        abort_if($real === false, 404);
        abort_unless(str_starts_with($real, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR) || $real === rtrim($root, DIRECTORY_SEPARATOR), 403);

        return $disk->download($path, $name);
    }
}
