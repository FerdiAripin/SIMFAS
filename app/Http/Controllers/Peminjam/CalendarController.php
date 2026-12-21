<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\BookingRoom;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(): View
    {
        $rooms = Room::where('status', 'active')->orderBy('name')->get();
        $items = InventoryItem::where('status', 'active')->orderBy('name')->get();

        return view('peminjam.calendar', compact('rooms', 'items'));
    }

    public function events(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'facility' => ['nullable', 'regex:/^(room|item):[0-9]+$/'],
        ]);

        $timezone = config('app.timezone');
        $start = Carbon::parse($data['start'])->setTimezone($timezone);
        $end = Carbon::parse($data['end'])->setTimezone($timezone);

        [$type, $id] = isset($data['facility']) ? explode(':', $data['facility']) : [null, null];

        $userId = $request->user()->id;
        $events = collect();

        if ($type !== 'item') {
            $bookingRooms = BookingRoom::with(['booking', 'room', 'approvals'])
                ->whereIn('status', BookingService::ACTIVE_STATUSES)
                ->when($type === 'room', fn ($query) => $query->where('room_id', (int) $id))
                ->whereHas('booking', fn ($query) => $query->overlapping($start, $end))
                ->get();

            foreach ($bookingRooms as $bookingRoom) {
                $events->push($this->event(
                    $bookingRoom->booking,
                    $this->effectiveStatus($bookingRoom->status, $bookingRoom->approvals),
                    $bookingRoom->room->name,
                    $userId,
                    'room-'.$bookingRoom->id
                ));
            }
        }

        if ($type !== 'room') {
            $bookingItems = BookingItem::with(['booking', 'item', 'approvals'])
                ->whereIn('status', BookingService::ACTIVE_STATUSES)
                ->when($type === 'item', fn ($query) => $query->where('inventory_item_id', (int) $id))
                ->whereHas('booking', fn ($query) => $query->overlapping($start, $end))
                ->get();

            foreach ($bookingItems as $bookingItem) {
                $events->push($this->event(
                    $bookingItem->booking,
                    $this->effectiveStatus($bookingItem->status, $bookingItem->approvals),
                    $bookingItem->item->name.' × '.$bookingItem->quantity,
                    $userId,
                    'item-'.$bookingItem->id
                ));
            }
        }

        return response()->json($events->values());
    }

    /**
     * Pengajuan yang sudah disetujui Petugas dan menunggu Admin Sarpras dianggap terisi.
     */
    private function effectiveStatus(string $status, $approvals): string
    {
        $held = $status === 'pending'
            && $approvals->contains(fn ($approval) => $approval->step === 'officer' && $approval->status === 'approved');

        return $held ? 'approved' : $status;
    }

    private function event(Booking $booking, string $status, string $label, int $userId, string $id): array
    {
        $own = $booking->user_id === $userId;
        $blocked = in_array($status, ['approved', 'in_use'], true);

        $suffix = $own
            ? 'Milikmu, '.($blocked ? 'disetujui' : 'menunggu')
            : ($blocked ? 'Terisi' : 'Diajukan');

        return [
            'id' => $id,
            'title' => "{$label} ({$suffix})",
            'start' => $booking->start_at->format('Y-m-d\TH:i:s'),
            'end' => $booking->end_at->format('Y-m-d\TH:i:s'),
            'color' => $own ? '#2563eb' : ($blocked ? '#dc2626' : '#f59e0b'),
        ];
    }
}
