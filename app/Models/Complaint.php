<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    use HasFactory;

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_RESOLVED = 'resolved';

    /** Transisi status diizinkan: Diajukan → Diproses → Selesai. */
    public const TRANSITIONS = [
        self::STATUS_SUBMITTED => [self::STATUS_PROCESSING],
        self::STATUS_PROCESSING => [self::STATUS_RESOLVED],
        self::STATUS_RESOLVED => [],
    ];

    protected $fillable = [
        'user_id',
        'room_id',
        'title',
        'description',
        'photo_path',
        'status',
        'handling_note',
        'estimated_resolution_date',
        'handled_by',
        'handled_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_resolution_date' => 'date',
            'handled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ComplaintEvent::class);
    }
}
