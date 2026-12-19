<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingItem;
use App\Models\BookingRoom;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const ROOM_BLOCKING_STATUSES = ['approved', 'in_use'];

    public const ITEM_RESERVING_STATUSES = ['approved'];

    public const ACTIVE_STATUSES = ['pending', 'approved', 'in_use'];

    /**
     * @param  array<int, int>  $roomIds
     * @param  array<int, int>  $itemQuantities  [inventory_item_id => quantity]
     */
    public function create(User $user, string $purpose, Carbon $start, Carbon $end, array $roomIds, array $itemQuantities): Booking
    {
        return DB::transaction(function () use ($user, $purpose, $start, $end, $roomIds, $itemQuantities) {
            $rooms = Room::whereIn('id', $roomIds)->lockForUpdate()->get();
            $items = InventoryItem::whereIn('id', array_keys($itemQuantities))->lockForUpdate()->get();

            $errors = [];

            if ($rooms->count() !== count($roomIds)) {
                $errors['rooms'][] = 'Ada ruangan yang tidak ditemukan.';
            }

            if ($items->count() !== count($itemQuantities)) {
                $errors['items'][] = 'Ada barang yang tidak ditemukan.';
            }

            foreach ($rooms as $room) {
                if ($room->status !== 'active') {
                    $errors['rooms'][] = "Ruangan {$room->name} sedang tidak tersedia.";
                } elseif ($this->roomIsBooked($room->id, $start, $end)) {
                    $errors['rooms'][] = "Ruangan {$room->name} sudah disetujui untuk peminjam lain pada waktu tersebut.";
                } elseif ($this->userHasRoomRequest($user->id, $room->id, $start, $end)) {
                    $errors['rooms'][] = "Kamu sudah mengajukan ruangan {$room->name} pada jadwal yang beririsan.";
                }
            }

            foreach ($items as $item) {
                $quantity = $itemQuantities[$item->id];

                if ($item->status !== 'active') {
                    $errors['items'][] = "Barang {$item->name} sedang tidak tersedia.";
                    continue;
                }

                $free = $this->itemFreeStock($item, $start, $end);

                if ($quantity > $free) {
                    $errors['items'][] = "Stok {$item->name} tidak mencukupi pada waktu tersebut (tersedia {$free} {$item->unit}).";
                }
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $booking = Booking::create([
                'booking_code' => Booking::generateCode(),
                'user_id' => $user->id,
                'borrower_name' => $user->name,
                'purpose' => $purpose,
                'start_at' => $start,
                'end_at' => $end,
                'status' => 'pending',
            ]);

            foreach ($rooms as $room) {
                $bookingRoom = $booking->rooms()->create(['room_id' => $room->id]);

                foreach (['officer', 'admin'] as $step) {
                    $bookingRoom->approvals()->create(['step' => $step]);
                }
            }

            foreach ($items as $item) {
                $bookingItem = $booking->items()->create([
                    'inventory_item_id' => $item->id,
                    'quantity' => $itemQuantities[$item->id],
                ]);

                $bookingItem->approvals()->create(['step' => 'officer']);

                if ($item->is_high_value || $item->requires_admin_approval) {
                    $bookingItem->approvals()->create(['step' => 'admin']);
                }
            }

            return $booking;
        });
    }

    public function cancel(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $roomIds = $booking->rooms()->pluck('id');
            $itemIds = $booking->items()->pluck('id');

            $booking->update(['status' => 'cancelled']);
            $booking->rooms()->update(['status' => 'cancelled']);
            $booking->items()->update(['status' => 'cancelled']);

            BookingApproval::where('status', 'pending')
                ->where(function ($query) use ($roomIds, $itemIds) {
                    $query->where(fn($sub) => $sub->where('approvable_type', BookingRoom::class)->whereIn('approvable_id', $roomIds))
                        ->orWhere(fn($sub) => $sub->where('approvable_type', BookingItem::class)->whereIn('approvable_id', $itemIds));
                })
                ->update(['status' => 'cancelled']);
        });
    }

    /**
     * Ruangan dianggap bentrok hanya jika sudah ada peminjaman yang disetujui atau sedang berjalan.
     */
    public function roomIsBooked(int $roomId, Carbon $start, Carbon $end): bool
    {
        return BookingRoom::where('room_id', $roomId)
            ->whereIn('status', self::ROOM_BLOCKING_STATUSES)
            ->whereHas('booking', fn($query) => $query->overlapping($start, $end))
            ->exists();
    }

    /**
     * Pengajuan lain yang masih bersaing (menunggu) untuk ruangan dan jadwal yang beririsan.
     */
    public function competingRoomRequests(int $roomId, Carbon $start, Carbon $end, ?int $exceptBookingRoomId = null)
    {
        return BookingRoom::with('booking')
            ->where('room_id', $roomId)
            ->where('status', 'pending')
            ->when($exceptBookingRoomId, fn($query) => $query->where('id', '!=', $exceptBookingRoomId))
            ->whereHas('booking', fn($query) => $query->overlapping($start, $end))
            ->get();
    }

    public function userHasRoomRequest(int $userId, int $roomId, Carbon $start, Carbon $end): bool
    {
        return BookingRoom::where('room_id', $roomId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->whereHas('booking', fn($query) => $query->where('user_id', $userId)->overlapping($start, $end))
            ->exists();
    }

    public function itemFreeStock(InventoryItem $item, Carbon $start, Carbon $end): int
    {
        $reserved = (int) BookingItem::where('inventory_item_id', $item->id)
            ->whereIn('status', self::ITEM_RESERVING_STATUSES)
            ->whereHas('booking', fn($query) => $query->overlapping($start, $end))
            ->sum('quantity');

        return max(0, $item->available_stock - $reserved);
    }
}
