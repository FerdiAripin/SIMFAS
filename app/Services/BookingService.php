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
                    $errors['items'][] = "Stok {$item->name} tidak mencukupi pada waktu tersebut: diminta {$quantity}, sisa {$free} {$item->unit} pada jadwal itu.";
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
     * Keputusan langkah Petugas (ruangan atau barang).
     */
    public function officerDecision(BookingRoom|BookingItem $part, User $officer, bool $approve, ?string $note): void
    {
        DB::transaction(function () use ($part, $officer, $approve, $note) {
            $part = $part::whereKey($part->getKey())->lockForUpdate()->firstOrFail();
            $booking = $part->booking;

            $approval = $part->approvals()
                ->where('step', 'officer')
                ->where('status', 'pending')
                ->first();

            if ($part->status !== 'pending' || ! $approval) {
                throw ValidationException::withMessages([
                    'note' => 'Pengajuan ini sudah diproses atau tidak lagi menunggu.',
                ]);
            }

            if ($approve) {
                if ($part instanceof BookingRoom) {
                    Room::withTrashed()->whereKey($part->room_id)->lockForUpdate()->first();

                    if ($this->roomIsBooked($part->room_id, $booking->start_at, $booking->end_at)) {
                        throw ValidationException::withMessages([
                            'note' => 'Tidak dapat disetujui: ruangan sudah disetujui untuk peminjam lain pada jadwal yang beririsan. Tolak pengajuan ini.',
                        ]);
                    }
                } else {
                    $item = InventoryItem::withTrashed()->whereKey($part->inventory_item_id)->lockForUpdate()->firstOrFail();
                    $free = $this->itemFreeStock($item, $booking->start_at, $booking->end_at);

                    if ($part->quantity > $free) {
                        throw ValidationException::withMessages([
                            'note' => "Stok {$item->name} tidak mencukupi pada jadwal ini (tersedia {$free} {$item->unit}).",
                        ]);
                    }
                }
            }

            $approval->update([
                'status' => $approve ? 'approved' : 'rejected',
                'approver_id' => $officer->id,
                'note' => $note,
                'acted_at' => now(),
            ]);

            if (! $approve) {
                $part->approvals()->where('status', 'pending')->update(['status' => 'cancelled']);
                $part->update(['status' => 'rejected']);
                $this->refreshStatus($booking);

                return;
            }

            if ($part instanceof BookingRoom) {
                $this->rejectCompetingRoomRequests($part, $officer);
            }

            if (! $part->approvals()->where('step', 'admin')->exists()) {
                $part->update(['status' => 'approved']);
                $this->refreshStatus($booking);
            }

            if ($part instanceof BookingItem) {
                $this->rejectInsufficientItemRequests($part, $officer);
            }
        });
    }

    /**
     * Keputusan akhir Admin Sarpras (hanya untuk bagian yang sudah disetujui Petugas).
     */
    public function adminDecision(BookingRoom|BookingItem $part, User $admin, bool $approve, ?string $note): void
    {
        DB::transaction(function () use ($part, $admin, $approve, $note) {
            $part = $part::whereKey($part->getKey())->lockForUpdate()->firstOrFail();
            $booking = $part->booking;

            $officerApproved = $part->approvals()
                ->where('step', 'officer')
                ->where('status', 'approved')
                ->exists();

            $approval = $part->approvals()
                ->where('step', 'admin')
                ->where('status', 'pending')
                ->first();

            if ($part->status !== 'pending' || ! $officerApproved || ! $approval) {
                throw ValidationException::withMessages([
                    'note' => 'Pengajuan ini belum disetujui Petugas, sudah diproses, atau tidak lagi menunggu.',
                ]);
            }

            if ($approve) {
                if ($part instanceof BookingRoom) {
                    Room::withTrashed()->whereKey($part->room_id)->lockForUpdate()->first();

                    if ($this->roomIsBooked($part->room_id, $booking->start_at, $booking->end_at, $part->id)) {
                        throw ValidationException::withMessages([
                            'note' => 'Tidak dapat disetujui: ruangan sudah disetujui untuk peminjam lain pada jadwal yang beririsan.',
                        ]);
                    }
                } else {
                    $item = InventoryItem::withTrashed()->whereKey($part->inventory_item_id)->lockForUpdate()->firstOrFail();
                    $free = $this->itemFreeStock($item, $booking->start_at, $booking->end_at, $part->id);

                    if ($part->quantity > $free) {
                        throw ValidationException::withMessages([
                            'note' => "Tidak dapat disetujui: stok {$item->name} tidak mencukupi pada jadwal ini (tersedia {$free} {$item->unit}).",
                        ]);
                    }
                }
            }

            $approval->update([
                'status' => $approve ? 'approved' : 'rejected',
                'approver_id' => $admin->id,
                'note' => $note,
                'acted_at' => now(),
            ]);

            $part->update(['status' => $approve ? 'approved' : 'rejected']);

            $this->refreshStatus($booking);
        });
    }

    /**
     * Tolak otomatis pengajuan lain yang masih bersaing untuk ruangan dan jadwal yang sama.
     */
    private function rejectCompetingRoomRequests(BookingRoom $winner, User $officer): void
    {
        $booking = $winner->booking;

        $competitors = BookingRoom::with('booking')
            ->where('room_id', $winner->room_id)
            ->where('id', '!=', $winner->id)
            ->where('status', 'pending')
            ->whereDoesntHave('approvals', fn($approval) => $approval->where('step', 'officer')->where('status', 'approved'))
            ->whereHas('booking', fn($query) => $query->overlapping($booking->start_at, $booking->end_at))
            ->lockForUpdate()
            ->get();

        foreach ($competitors as $competitor) {
            $this->autoReject(
                $competitor,
                $officer,
                'Ditolak otomatis: ruangan sudah ada yang mengisi (pengajuan lain pada jadwal ini sudah disetujui).'
            );
        }
    }

    /**
     * Tolak otomatis pengajuan barang lain yang jumlahnya sudah tidak muat di sisa stok.
     */
    private function rejectInsufficientItemRequests(BookingItem $approved, User $officer): void
    {
        $booking = $approved->booking;
        $item = InventoryItem::withTrashed()->find($approved->inventory_item_id);

        if (! $item) {
            return;
        }

        $competitors = BookingItem::with('booking')
            ->where('inventory_item_id', $approved->inventory_item_id)
            ->where('id', '!=', $approved->id)
            ->where('status', 'pending')
            ->whereDoesntHave('approvals', fn($approval) => $approval->where('step', 'officer')->where('status', 'approved'))
            ->whereHas('booking', fn($query) => $query->overlapping($booking->start_at, $booking->end_at))
            ->lockForUpdate()
            ->get();

        foreach ($competitors as $competitor) {
            $free = $this->itemFreeStock($item, $competitor->booking->start_at, $competitor->booking->end_at);

            if ($competitor->quantity > $free) {
                $this->autoReject(
                    $competitor,
                    $officer,
                    'Ditolak otomatis: stok tidak mencukupi (sebagian stok sudah disetujui untuk peminjam lain pada jadwal ini).'
                );
            }
        }
    }

    private function autoReject(BookingRoom|BookingItem $part, User $officer, string $note): void
    {
        $part->approvals()
            ->where('step', 'officer')
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'approver_id' => $officer->id,
                'note' => $note,
                'acted_at' => now(),
            ]);

        $part->approvals()->where('status', 'pending')->update(['status' => 'cancelled']);
        $part->update(['status' => 'rejected']);

        $this->refreshStatus($part->booking);
    }

    /**
     * Hitung ulang status pengajuan dari status semua bagiannya.
     */
    public function refreshStatus(Booking $booking): void
    {
        if (! in_array($booking->status, ['pending', 'approved'], true)) {
            return;
        }

        $statuses = $booking->rooms()->pluck('status')->merge($booking->items()->pluck('status'));

        if ($statuses->isEmpty()) {
            return;
        }

        $new = match (true) {
            $statuses->contains('pending') => 'pending',
            $statuses->contains(fn($status) => in_array($status, ['approved', 'in_use', 'completed'], true)) => 'approved',
            $statuses->contains('rejected') => 'rejected',
            default => 'cancelled',
        };

        if ($new !== $booking->status) {
            $booking->update(['status' => $new]);
        }
    }

    /**
     * Ruangan dianggap terpakai jika sudah disetujui/berjalan, atau sudah disetujui Petugas dan menunggu Admin Sarpras.
     */
    public function roomIsBooked(int $roomId, Carbon $start, Carbon $end, ?int $exceptBookingRoomId = null): bool
    {
        return BookingRoom::where('room_id', $roomId)
            ->when($exceptBookingRoomId, fn($query) => $query->where('id', '!=', $exceptBookingRoomId))
            ->blocking()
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

    /**
     * Pengajuan lain yang masih bersaing (menunggu) untuk barang dan jadwal yang beririsan.
     */
    public function competingItemRequests(int $itemId, Carbon $start, Carbon $end, ?int $exceptBookingItemId = null)
    {
        return BookingItem::with('booking')
            ->where('inventory_item_id', $itemId)
            ->where('status', 'pending')
            ->when($exceptBookingItemId, fn($query) => $query->where('id', '!=', $exceptBookingItemId))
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

    public function itemFreeStock(InventoryItem $item, Carbon $start, Carbon $end, ?int $exceptBookingItemId = null): int
    {
        $reserved = (int) BookingItem::where('inventory_item_id', $item->id)
            ->when($exceptBookingItemId, fn($query) => $query->where('id', '!=', $exceptBookingItemId))
            ->reserving()
            ->whereHas('booking', fn($query) => $query->overlapping($start, $end))
            ->sum('quantity');

        return max(0, $item->available_stock - $reserved);
    }
}
