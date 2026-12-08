<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Facility extends Model
{
    use HasFactory;

    public const CATEGORY_ROOM = 'room';

    public const CATEGORY_SHARED = 'shared';

    protected $fillable = [
        'name',
        'category',
        'description',
        'icon',
    ];

    public function rooms(): BelongsToMany
    {
        return $this->belongsToMany(Room::class, 'facility_room')->withTimestamps();
    }
}
