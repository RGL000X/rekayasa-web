<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Calon penghuni. */
    public const ROLE_PROSPECTIVE = 'prospective';

    /** Penghuni. */
    public const ROLE_TENANT = 'tenant';

    /** Admin/pemilik kost. */
    public const ROLE_ADMIN = 'admin';

    /** Verifikasi KTP menunggu keputusan admin. */
    public const ID_CARD_VERIFICATION_PENDING = 'menunggu';

    /** KTP ditolak admin; calon penghuni perlu memeriksa data. */
    public const ID_CARD_VERIFICATION_REJECTED = 'ditolak';

    /** KTP diterima admin. */
    public const ID_CARD_VERIFICATION_ACCEPTED = 'diterima';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        // 'role' TIDAK mass-assignable; hanya `forceFill` oleh kode tepercaya / admin (changeRole). Mencegah eskalasi peran.
        'whatsapp',
        'origin_address',
        'id_card_path',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'id_card_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'id_card_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTenant(): bool
    {
        return $this->role === self::ROLE_TENANT;
    }

    public function isProspective(): bool
    {
        return $this->role === self::ROLE_PROSPECTIVE;
    }

    public function isIdCardVerified(): bool
    {
        return $this->id_card_verified_at !== null;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }
}
