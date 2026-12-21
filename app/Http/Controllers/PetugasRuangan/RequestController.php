<?php

namespace App\Http\Controllers\PetugasRuangan;

use App\Http\Controllers\Controller;
use App\Models\BookingRoom;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $roomIds = $user->assignedRooms()->pluck('rooms.id');
        $tab = $request->input('tab') === 'processed' ? 'processed' : 'pending';

        $requests = BookingRoom::with(['booking', 'room', 'approvals'])
            ->whereIn('room_id', $roomIds)
            ->when($tab === 'pending', fn($query) => $query
                ->where('status', 'pending')
                ->whereHas('approvals', fn($approval) => $approval->where('step', 'officer')->where('status', 'pending')))
            ->when($tab === 'processed', fn($query) => $query
                ->whereHas('approvals', fn($approval) => $approval->where('step', 'officer')->whereIn('status', ['approved', 'rejected'])))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('petugas-ruangan.requests.index', compact('requests', 'tab'));
    }

    public function show(BookingRoom $bookingRoom): View
    {
        $this->authorizeRoom($bookingRoom);

        $bookingRoom->load(['booking.user', 'room', 'approvals.approver']);

        $booking = $bookingRoom->booking;

        $competing = $this->bookings->competingRoomRequests(
            $bookingRoom->room_id,
            $booking->start_at,
            $booking->end_at,
            $bookingRoom->id
        );

        $alreadyBooked = $this->bookings->roomIsBooked($bookingRoom->room_id, $booking->start_at, $booking->end_at);

        $officerApproval = $bookingRoom->approvals->firstWhere('step', 'officer');
        $canDecide = $bookingRoom->status === 'pending' && $officerApproval?->status === 'pending';

        return view('petugas-ruangan.requests.show', compact('bookingRoom', 'booking', 'competing', 'alreadyBooked', 'canDecide'));
    }

    public function approve(Request $request, BookingRoom $bookingRoom): RedirectResponse
    {
        $this->authorizeRoom($bookingRoom);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookings->officerDecision($bookingRoom, $user, true, $data['note'] ?? null);

        return redirect()
            ->route('petugas-ruangan.requests.index')
            ->with('status', 'Pengajuan disetujui di tahap Petugas. Menunggu persetujuan akhir Admin Sarpras.');
    }

    public function reject(Request $request, BookingRoom $bookingRoom): RedirectResponse
    {
        $this->authorizeRoom($bookingRoom);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Catatan wajib diisi saat menolak pengajuan.',
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookings->officerDecision($bookingRoom, $user, false, $data['note']);

        return redirect()
            ->route('petugas-ruangan.requests.index')
            ->with('status', 'Pengajuan ditolak.');
    }

    private function authorizeRoom(BookingRoom $bookingRoom): void
    {
        $bookingRoom->loadMissing('room');

        abort_unless(
            $bookingRoom->room->officers()->where('users.id', Auth::id())->exists(),
            403
        );
    }
}
