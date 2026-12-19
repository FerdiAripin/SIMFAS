<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $userId = Auth::id();

        $stats = [
            'Total pengajuan' => Booking::where('user_id', $userId)->count(),
            'Menunggu persetujuan' => Booking::where('user_id', $userId)->where('status', 'pending')->count(),
            'Disetujui' => Booking::where('user_id', $userId)->where('status', 'approved')->count(),
            'Selesai' => Booking::where('user_id', $userId)->where('status', 'completed')->count(),
        ];

        $recent = Booking::where('user_id', $userId)
            ->with(['rooms.room', 'items.item'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('peminjam.dashboard', compact('stats', 'recent'));
    }
}
