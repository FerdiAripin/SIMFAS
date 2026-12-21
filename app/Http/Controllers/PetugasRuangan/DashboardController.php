<?php

namespace App\Http\Controllers\PetugasRuangan;

use App\Http\Controllers\Controller;
use App\Models\BookingRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $rooms = $user->assignedRooms()->orderBy('name')->get();
        $roomIds = $rooms->pluck('id');

        $stats = [
            'Ruangan dikelola' => $rooms->count(),
            'Menunggu persetujuan saya' => BookingRoom::whereIn('room_id', $roomIds)
                ->where('status', 'pending')
                ->whereHas('approvals', fn($query) => $query->where('step', 'officer')->where('status', 'pending'))
                ->count(),
            'Sudah saya proses' => BookingRoom::whereIn('room_id', $roomIds)
                ->whereHas('approvals', fn($query) => $query->where('step', 'officer')
                    ->where('approver_id', $user->id)
                    ->whereIn('status', ['approved', 'rejected']))
                ->count(),
        ];

        return view('petugas-ruangan.dashboard', compact('stats', 'rooms'));
    }
}
