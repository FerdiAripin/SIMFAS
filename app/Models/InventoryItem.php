<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use SoftDeletes;

    public const STATUS_LABELS = [
        'active' => 'Aktif',
        'maintenance' => 'Perbaikan',
        'inactive' => 'Nonaktif',
    ];

    protected $fillable = [
        'inventory_category_id',
        'code',
        'name',
        'description',
        'photo',
        'unit',
        'total_stock',
        'available_stock',
        'is_high_value',
        'requires_admin_approval',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_high_value' => 'boolean',
            'requires_admin_approval' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }

    public function officers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'inventory_officers', 'inventory_item_id', 'user_id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }
}
