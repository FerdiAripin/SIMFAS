<table class="min-w-full divide-y divide-gray-200 text-sm">
    <thead class="bg-gray-50">
        <tr>
            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
            <th class="px-4 py-3 text-left font-medium text-gray-500">Jadwal</th>
            <th class="px-4 py-3 text-left font-medium text-gray-500">Fasilitas</th>
            <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
            <th class="px-4 py-3 text-right font-medium text-gray-500">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-200">
        @forelse ($bookings as $booking)
            <tr>
                <td class="px-4 py-3 text-gray-900 whitespace-nowrap">{{ $booking->booking_code }}</td>
                <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                    {{ $booking->start_at->format('d/m/Y H:i') }}<br>
                    <span class="text-xs">s.d. {{ $booking->end_at->format('d/m/Y H:i') }}</span>
                </td>
                <td class="px-4 py-3 text-gray-600">
                    @foreach ($booking->rooms as $bookingRoom)
                        <div>{{ $bookingRoom->room->name }}</div>
                    @endforeach
                    @foreach ($booking->items as $bookingItem)
                        <div>{{ $bookingItem->item->name }} ({{ $bookingItem->quantity }})</div>
                    @endforeach
                </td>
                <td class="px-4 py-3">
                    <x-status-badge :status="$booking->status" :label="\App\Models\Booking::STATUS_LABELS[$booking->status] ?? $booking->status" />
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('peminjam.bookings.show', $booking) }}" class="text-indigo-600 hover:text-indigo-900">Detail</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada pengajuan.</td>
            </tr>
        @endforelse
    </tbody>
</table>
