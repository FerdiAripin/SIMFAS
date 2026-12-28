<?php

namespace App\Http\Controllers\PetugasInventaris;

use App\Http\Controllers\Controller;
use App\Models\BookingItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $items = $user->assignedItems()->orderBy('name')->get();
        $itemIds = $items->pluck('id');

        $stats = [
            'Barang dikelola' => $items->count(),
            'Menunggu persetujuan saya' => BookingItem::whereIn('inventory_item_id', $itemIds)
                ->where('status', 'pending')
                ->whereHas('approvals', fn ($query) => $query->where('step', 'officer')->where('status', 'pending'))
                ->count(),
            'Sudah saya proses' => BookingItem::whereIn('inventory_item_id', $itemIds)
                ->whereHas('approvals', fn ($query) => $query->where('step', 'officer')
                    ->where('approver_id', $user->id)
                    ->whereIn('status', ['approved', 'rejected']))
                ->count(),
        ];

        return view('petugas-inventaris.dashboard', compact('stats', 'items'));
    }
}
