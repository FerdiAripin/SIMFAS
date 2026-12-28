<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function index(Request $request): View
    {
        $bookings = Booking::where('user_id', Auth::id())
            ->with(['rooms.room', 'items.item'])
            ->when($request->filled('status'), fn($query) => $query->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('peminjam.bookings.index', compact('bookings'));
    }

    public function create(): View
    {
        $rooms = Room::where('status', 'active')->orderBy('name')->get();
        $items = InventoryItem::with('category')
            ->where('status', 'active')
            ->where('available_stock', '>', 0)
            ->orderBy('name')
            ->get();

        return view('peminjam.bookings.create', compact('rooms', 'items'));
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start_at' => ['required', 'date'],
            'end_at' => ['required', 'date', 'after:start_at'],
        ]);

        $start = Carbon::parse($data['start_at']);
        $end = Carbon::parse($data['end_at']);
        $userId = $request->user()->id;

        $rooms = Room::where('status', 'active')->pluck('id')->mapWithKeys(function ($id) use ($start, $end, $userId) {
            $state = match (true) {
                $this->bookings->roomIsBooked($id, $start, $end) => 'booked',
                $this->bookings->userHasRoomRequest($userId, $id, $start, $end) => 'mine',
                default => 'free',
            };

            return [$id => $state];
        });

        $items = InventoryItem::where('status', 'active')->get()->mapWithKeys(
            fn($item) => [$item->id => $this->bookings->itemFreeStock($item, $start, $end)]
        );

        return response()->json(['rooms' => $rooms, 'items' => $items]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'purpose' => ['required', 'string', 'max:1000'],
            'start_at' => ['required', 'date', 'after:now'],
            'end_at' => ['required', 'date', 'after:start_at'],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => ['integer'],
            'items' => ['nullable', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'start_at.after' => 'Waktu mulai harus setelah waktu sekarang.',
            'end_at.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        $roomIds = array_values(array_unique(array_map('intval', $data['rooms'] ?? [])));

        $itemQuantities = collect($data['items'] ?? [])
            ->map(fn($quantity) => (int) $quantity)
            ->filter(fn($quantity) => $quantity > 0)
            ->all();

        if (! $roomIds && ! $itemQuantities) {
            throw ValidationException::withMessages([
                'rooms' => 'Pilih minimal satu ruangan atau satu barang inventaris.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        $booking = $this->bookings->create(
            $user,
            $data['purpose'],
            Carbon::parse($data['start_at']),
            Carbon::parse($data['end_at']),
            $roomIds,
            $itemQuantities
        );

        return redirect()
            ->route('peminjam.bookings.show', $booking)
            ->with('status', 'Pengajuan berhasil dikirim dengan kode ' . $booking->booking_code . '.');
    }

    public function show(Booking $booking): View
    {
        abort_unless($booking->user_id === Auth::id(), 403);

        $booking->load(['rooms.room', 'rooms.approvals.approver', 'items.item', 'items.approvals.approver']);

        return view('peminjam.bookings.show', compact('booking'));
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        abort_unless($booking->user_id === Auth::id(), 403);

        if (! in_array($booking->status, ['pending', 'approved'], true) || $booking->start_at->isPast()) {
            return redirect()
                ->route('peminjam.bookings.show', $booking)
                ->with('error', 'Peminjaman ini tidak dapat dibatalkan.');
        }

        $this->bookings->cancel($booking);

        return redirect()
            ->route('peminjam.bookings.show', $booking)
            ->with('status', 'Peminjaman berhasil dibatalkan.');
    }
}
