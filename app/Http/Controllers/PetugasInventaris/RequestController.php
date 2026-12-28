<?php

namespace App\Http\Controllers\PetugasInventaris;

use App\Http\Controllers\Controller;
use App\Models\BookingItem;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $itemIds = $user->assignedItems()->pluck('inventory_items.id');
        $tab = $request->input('tab') === 'processed' ? 'processed' : 'pending';

        $requests = BookingItem::with(['booking', 'item', 'approvals'])
            ->whereIn('inventory_item_id', $itemIds)
            ->when($tab === 'pending', fn ($query) => $query
                ->where('status', 'pending')
                ->whereHas('approvals', fn ($approval) => $approval->where('step', 'officer')->where('status', 'pending')))
            ->when($tab === 'processed', fn ($query) => $query
                ->whereHas('approvals', fn ($approval) => $approval->where('step', 'officer')->whereIn('status', ['approved', 'rejected'])))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('petugas-inventaris.requests.index', compact('requests', 'tab'));
    }

    public function show(BookingItem $bookingItem): View
    {
        $this->authorizeItem($bookingItem);

        $bookingItem->load(['booking.user', 'item', 'approvals.approver']);

        $booking = $bookingItem->booking;
        $item = $bookingItem->item;

        $freeStock = $this->bookings->itemFreeStock($item, $booking->start_at, $booking->end_at);

        $competing = $this->bookings->competingItemRequests(
            $item->id,
            $booking->start_at,
            $booking->end_at,
            $bookingItem->id
        );

        $needsAdmin = $bookingItem->approvals->contains('step', 'admin');
        $officerApproval = $bookingItem->approvals->firstWhere('step', 'officer');
        $canDecide = $bookingItem->status === 'pending' && $officerApproval?->status === 'pending';
        $insufficient = $bookingItem->quantity > $freeStock;

        return view('petugas-inventaris.requests.show', compact(
            'bookingItem',
            'booking',
            'item',
            'freeStock',
            'competing',
            'needsAdmin',
            'canDecide',
            'insufficient'
        ));
    }

    public function approve(Request $request, BookingItem $bookingItem): RedirectResponse
    {
        $this->authorizeItem($bookingItem);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookings->officerDecision($bookingItem, $user, true, $data['note'] ?? null);

        $bookingItem->refresh();

        return redirect()
            ->route('petugas-inventaris.requests.index')
            ->with('status', $bookingItem->status === 'approved'
                ? 'Pengajuan barang disetujui.'
                : 'Pengajuan disetujui di tahap Petugas. Menunggu persetujuan akhir Admin Sarpras.');
    }

    public function reject(Request $request, BookingItem $bookingItem): RedirectResponse
    {
        $this->authorizeItem($bookingItem);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Catatan wajib diisi saat menolak pengajuan.',
        ]);

        /** @var User $user */
        $user = $request->user();

        $this->bookings->officerDecision($bookingItem, $user, false, $data['note']);

        return redirect()
            ->route('petugas-inventaris.requests.index')
            ->with('status', 'Pengajuan ditolak.');
    }

    private function authorizeItem(BookingItem $bookingItem): void
    {
        $bookingItem->loadMissing('item');

        abort_unless(
            $bookingItem->item->officers()->where('users.id', Auth::id())->exists(),
            403
        );
    }
}
