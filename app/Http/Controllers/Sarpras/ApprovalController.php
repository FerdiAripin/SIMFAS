<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\BookingItem;
use App\Models\BookingRoom;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(): View
    {
        $rooms = BookingRoom::with(['booking', 'room', 'approvals.approver'])
            ->where('status', 'pending')
            ->whereHas('approvals', fn ($query) => $query->where('step', 'officer')->where('status', 'approved'))
            ->whereHas('approvals', fn ($query) => $query->where('step', 'admin')->where('status', 'pending'))
            ->oldest('id')
            ->paginate(10, ['*'], 'rooms_page')
            ->withQueryString();

        $items = BookingItem::with(['booking', 'item', 'approvals.approver'])
            ->where('status', 'pending')
            ->whereHas('approvals', fn ($query) => $query->where('step', 'officer')->where('status', 'approved'))
            ->whereHas('approvals', fn ($query) => $query->where('step', 'admin')->where('status', 'pending'))
            ->oldest('id')
            ->paginate(10, ['*'], 'items_page')
            ->withQueryString();

        return view('sarpras.approvals.index', compact('rooms', 'items'));
    }

    public function show(string $type, int $id): View
    {
        $part = $this->resolve($type, $id);
        $booking = $part->booking;

        $officerApproval = $part->approvals->firstWhere('step', 'officer');
        $adminApproval = $part->approvals->firstWhere('step', 'admin');

        $canDecide = $part->status === 'pending'
            && $officerApproval?->status === 'approved'
            && $adminApproval?->status === 'pending';

        $conflict = null;

        if ($type === 'room') {
            if ($this->bookings->roomIsBooked($part->room_id, $booking->start_at, $booking->end_at, $part->id)) {
                $conflict = 'Ruangan ini sudah disetujui untuk peminjam lain pada jadwal yang beririsan, jadi tidak dapat disetujui. Silakan tolak dengan catatan.';
            }
        } else {
            $free = $this->bookings->itemFreeStock($part->item, $booking->start_at, $booking->end_at, $part->id);

            if ($part->quantity > $free) {
                $conflict = "Stok tidak mencukupi untuk jadwal ini (tersedia {$free} {$part->item->unit}, diminta {$part->quantity}). Silakan tolak dengan catatan.";
            }
        }

        return view('sarpras.approvals.show', compact('type', 'part', 'booking', 'canDecide', 'conflict'));
    }

    public function approve(Request $request, string $type, int $id): RedirectResponse
    {
        $part = $this->resolve($type, $id);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookings->adminDecision($part, $user, true, $data['note'] ?? null);

        return redirect()
            ->route('sarpras.approvals.index')
            ->with('status', 'Pengajuan disetujui.');
    }

    public function reject(Request $request, string $type, int $id): RedirectResponse
    {
        $part = $this->resolve($type, $id);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Catatan wajib diisi saat menolak pengajuan.',
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookings->adminDecision($part, $user, false, $data['note']);

        return redirect()
            ->route('sarpras.approvals.index')
            ->with('status', 'Pengajuan ditolak.');
    }

    private function resolve(string $type, int $id): BookingRoom|BookingItem
    {
        return match ($type) {
            'room' => BookingRoom::with(['booking.user', 'room', 'approvals.approver'])->findOrFail($id),
            'item' => BookingItem::with(['booking.user', 'item', 'approvals.approver'])->findOrFail($id),
            default => abort(404),
        };
    }
}
