<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Semua Peminjaman
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <form method="GET" class="grid grid-cols-1 gap-2 sm:grid-cols-5">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Kode atau nama peminjam"
                       class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <select name="status" class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Booking::STATUS_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <input type="date" name="from" value="{{ request('from') }}"
                       class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <input type="date" name="to" value="{{ request('to') }}"
                       class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <x-primary-button class="justify-center">Filter</x-primary-button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Kode</th>
                            <th class="px-4 py-3 text-left font-medium text-gray-500">Peminjam</th>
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
                                <td class="px-4 py-3 text-gray-600">{{ $booking->borrower_name }}</td>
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
                                    <a href="{{ route('sarpras.bookings.show', $booking) }}" class="text-indigo-600 hover:text-indigo-900">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">Tidak ada peminjaman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $bookings->links() }}
        </div>
    </div>
</x-app-layout>
