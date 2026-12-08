<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_BOOKED = 'booked';

    public const STATUS_OCCUPIED = 'occupied';

    public const STATUS_MAINTENANCE = 'maintenance';

    protected $fillable = [
        'building_id',
        'number',
        'floor',
        'size',
        'monthly_rent',
        'status',
        'available_at',
        'description',
        'photo',
        'terms',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'decimal:2',
            'floor' => 'integer',
            'available_at' => 'date',
        ];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'facility_room')->withTimestamps();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function residents(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function activeResident(): HasOne
    {
        return $this->hasOne(Resident::class)->where('status', Resident::STATUS_ACTIVE);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /** Kamar sedang terpakai/terbooking: jangan dihapus. */
    public function isInUse(): bool
    {
        if (in_array($this->status, [self::STATUS_BOOKED, self::STATUS_OCCUPIED], true)) {
            return true;
        }

        if ($this->activeResident()->exists()) {
            return true;
        }

        return $this->bookings()
            ->whereIn('status', [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])
            ->exists();
    }
}
