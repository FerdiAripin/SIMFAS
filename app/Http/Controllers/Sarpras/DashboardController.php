<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingRoom;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $awaitingRooms = BookingRoom::where('status', 'pending')
            ->whereHas('approvals', fn ($query) => $query->where('step', 'officer')->where('status', 'approved'))
            ->whereHas('approvals', fn ($query) => $query->where('step', 'admin')->where('status', 'pending'))
            ->count();

        $awaitingItems = BookingItem::where('status', 'pending')
            ->whereHas('approvals', fn ($query) => $query->where('step', 'officer')->where('status', 'approved'))
            ->whereHas('approvals', fn ($query) => $query->where('step', 'admin')->where('status', 'pending'))
            ->count();

        $stats = [
            'Menunggu persetujuan akhir' => $awaitingRooms + $awaitingItems,
            'Peminjaman disetujui (mendatang)' => Booking::where('status', 'approved')->where('start_at', '>=', now())->count(),
            'Ruangan aktif' => Room::where('status', 'active')->count(),
            'Total ruangan' => Room::count(),
            'Jenis inventaris' => InventoryItem::count(),
            'Petugas ruangan' => User::role('petugas_ruangan')->count(),
            'Petugas inventaris' => User::role('petugas_inventaris')->count(),
        ];

        return view('sarpras.dashboard', compact('stats'));
    }
}
