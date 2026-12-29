<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $bookings = Booking::with(['rooms.room', 'items.item'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();

                $query->where(function ($sub) use ($keyword) {
                    $sub->where('booking_code', 'like', "%{$keyword}%")
                        ->orWhere('borrower_name', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('start_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('start_at', '<=', $request->input('to')))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('sarpras.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking): View
    {
        $booking->load([
            'user',
            'rooms.room',
            'rooms.approvals.approver',
            'items.item',
            'items.approvals.approver',
        ]);

        return view('sarpras.bookings.show', compact('booking'));
    }
}
