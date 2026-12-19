<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'Ruangan aktif' => Room::where('status', 'active')->count(),
            'Total ruangan' => Room::count(),
            'Jenis inventaris' => InventoryItem::count(),
            'Petugas ruangan' => User::role('petugas_ruangan')->count(),
            'Petugas inventaris' => User::role('petugas_inventaris')->count(),
        ];

        return view('sarpras.dashboard', compact('stats'));
    }
}
