<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    public const STATUS_LABELS = [
        'active' => 'Aktif',
        'maintenance' => 'Perawatan',
        'inactive' => 'Nonaktif',
    ];

    protected $fillable = [
        'code',
        'name',
        'location',
        'capacity',
        'description',
        'photo',
        'status',
    ];

    public function checklistItems(): HasMany
    {
        return $this->hasMany(RoomChecklistItem::class);
    }

    public function officers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'room_officers');
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }
}
