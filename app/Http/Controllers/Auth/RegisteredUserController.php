<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'whatsapp' => ['required', 'string', 'max:20'],
            'origin_address' => ['required', 'string', 'max:1000'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // KTP wajib; file privat; tipe + ukuran dibatasi; tidak disimpan ke direktori publik.
            'id_card' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            // 'role' sengaja TIDAK diterima dari input; selalu prospective.
        ]);

        // Simpan KTP ke disk PRIVAT (bukan 'public'); nama file diacak.
        $idCardPath = $request->file('id_card')->store('id-cards', 'local');

        try {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'whatsapp' => $validated['whatsapp'],
                'origin_address' => $validated['origin_address'],
                'password' => Hash::make($validated['password']),
                'id_card_path' => $idCardPath,
            ]);

            // Peran TIDAK dari input; selalu prospective; hanya `forceFill` kode tepercaya.
            $user->forceFill(['role' => User::ROLE_PROSPECTIVE])->save();
        } catch (\Throwable $e) {
            // Jangan tinggalkan file privat menggantung bila pembuatan akun gagal.
            Storage::disk('local')->delete($idCardPath);

            throw $e;
        }

        $notifications->sendToAdmins(
            'account_verification_pending',
            'Verifikasi akun menunggu',
            $user->name.' mendaftar dan menunggu verifikasi KTP.',
            route('admin.penghuni.verify', $user),
            'account_verification_pending:user:'.$user->id,
        );

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
