<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class BookingItem extends Model
{
    protected $fillable = ['booking_id', 'inventory_item_id', 'quantity', 'status'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id')->withTrashed();
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(BookingApproval::class, 'approvable');
    }

    /**
     * Stok terpegang: sudah disetujui, atau sudah disetujui Petugas dan menunggu Admin Sarpras.
     */
    public function scopeReserving(Builder $query): Builder
    {
        return $query->where(function ($outer) {
            $outer->where('status', 'approved')
                ->orWhere(function ($held) {
                    $held->where('status', 'pending')
                        ->whereHas('approvals', fn ($approval) => $approval
                            ->where('step', 'officer')
                            ->where('status', 'approved'));
                });
        });
    }
}
