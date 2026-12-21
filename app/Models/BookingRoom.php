<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BookingRoom extends Model
{
    protected $fillable = ['booking_id', 'room_id', 'status'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(BookingApproval::class, 'approvable');
    }

    /**
     * Slot terpakai: sudah disetujui/berjalan, atau sudah disetujui Petugas dan menunggu Admin Sarpras.
     */
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where(function ($outer) {
            $outer->whereIn('status', ['approved', 'in_use'])
                ->orWhere(function ($held) {
                    $held->where('status', 'pending')
                        ->whereHas('approvals', fn ($approval) => $approval
                            ->where('step', 'officer')
                            ->where('status', 'approved'));
                });
        });
    }
}
